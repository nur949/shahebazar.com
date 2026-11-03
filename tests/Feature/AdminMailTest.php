<?php

namespace Tests\Feature;

use App\Models\Mailbox;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\MailboxClient;
use App\Support\Sanitizer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AdminMailTest extends TestCase
{
    use RefreshDatabase;

    private Mailbox $mailbox;

    private FakeMailboxClient $client;

    protected function setUp(): void
    {
        parent::setUp();
        $this->mailbox = Mailbox::create(['address' => 'sales@shahebazar.com', 'name' => 'Sales', 'password' => 'Mailbox#2026']);
        $this->client = new FakeMailboxClient($this->mailbox);
        $this->app->bind(MailboxClient::class, fn () => $this->client);
    }

    private function admin(): User
    {
        return User::firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Admin', 'password' => bcrypt('Secret#2026'), 'is_admin' => true]);
    }

    private function staff(string $module): User
    {
        $role = Role::create(['name' => 'Staff '.$module]);
        $role->permissions()->attach(Permission::firstOrCreate(['name' => $module.'-test', 'module' => $module])->id);

        return User::create(['name' => 'Staff', 'email' => 'staff@example.test', 'password' => bcrypt('Secret#2026'), 'role_id' => $role->id]);
    }

    public function test_the_password_is_encrypted_at_rest_and_hidden(): void
    {
        $this->assertNotSame('Mailbox#2026', DB::table('mailboxes')->value('password'));
        $this->assertSame('Mailbox#2026', $this->mailbox->fresh()->password);
        $this->assertArrayNotHasKey('password', $this->mailbox->toArray());
    }

    public function test_staff_without_the_mail_permission_get_a_403(): void
    {
        $this->actingAs($this->staff('orders'))
            ->get(route('admin.mail.folder', $this->mailbox))
            ->assertForbidden();
    }

    public function test_guests_are_sent_to_the_login(): void
    {
        $this->get(route('admin.mail.folder', $this->mailbox))->assertRedirect();
        $this->post(route('admin.mail.send'), [])->assertRedirect();
    }

    public function test_mail_staff_can_read_but_only_super_admins_manage_accounts(): void
    {
        $staff = $this->staff('mail');

        $this->actingAs($staff)->get(route('admin.mail.folder', $this->mailbox))->assertOk()->assertSee('Hello from a customer')->assertDontSee('Mail accounts');
        $this->actingAs($staff)->get(route('admin.mail.accounts'))->assertForbidden();
        $this->actingAs($staff)->delete(route('admin.mail.accounts.destroy', $this->mailbox))->assertForbidden();
        $this->assertDatabaseHas('mailboxes', ['id' => $this->mailbox->id]);
    }

    public function test_an_unknown_folder_is_not_routed(): void
    {
        $this->actingAs($this->admin())->get('/'.config('app.admin_path').'/mail/'.$this->mailbox->id.'/INBOX.secret')->assertNotFound();
    }

    public function test_a_mail_server_failure_shows_a_message_and_no_secrets(): void
    {
        $this->client->failWith = 'Could not open sales@shahebazar.com: auth';

        $this->actingAs($this->admin())
            ->get(route('admin.mail.folder', $this->mailbox))
            ->assertOk()
            ->assertSee('Could not reach sales@shahebazar.com')
            ->assertDontSee('Mailbox#2026');
    }

    public function test_html_mail_renders_sanitized_inside_a_sandboxed_frame(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.mail.show', [$this->mailbox, 'inbox', 7]))
            ->assertOk();

        $response->assertSee('sandbox="allow-same-origin allow-popups allow-popups-to-escape-sandbox"', false);
        $response->assertDontSee('allow-scripts', false);
        $response->assertSee('Segoe UI', false);
        $this->assertStringNotContainsString('Inter', explode('</style>', explode('srcdoc="', $response->getContent())[1])[0]);
        $response->assertSee('img-src data:&quot;', false);
        $response->assertDontSee('onerror', false);
        $response->assertDontSee('alert(1)', false);
    }

    public function test_show_images_opens_the_frame_to_https_images(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.mail.show', [$this->mailbox, 'inbox', 7, 'images' => 1]))
            ->assertSee('img-src data: https:', false);
    }

    public function test_sanitizer_strips_active_content(): void
    {
        $clean = Sanitizer::mail('<p style="color:red">Hi</p><script>x()</script><img src="https://a.test/p.png" onerror="x()"><a href="javascript:x()">y</a><iframe src="https://a.test"></iframe>');

        $this->assertStringContainsString('Hi', $clean);
        $this->assertStringNotContainsString('script', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('<iframe', $clean);
    }

    public function test_a_missing_mail_is_a_404(): void
    {
        $this->actingAs($this->admin())->get(route('admin.mail.show', [$this->mailbox, 'inbox', 999]))->assertNotFound();
    }

    public function test_attachments_always_download_under_a_safe_name(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('admin.mail.attachment', [$this->mailbox, 'inbox', 7, '2']))
            ->assertOk();

        $this->assertStringStartsWith('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertSame('application/octet-stream', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.._etc_passwd.html', $response->headers->get('Content-Disposition'));
    }

    public function test_sending_passes_clean_values_to_the_client(): void
    {
        $this->actingAs($this->admin())->post(route('admin.mail.send'), [
            'mailbox_id' => $this->mailbox->id,
            'to' => 'a@example.com, b@example.com',
            'subject' => "Your order\r\nBcc: evil@example.com",
            'body' => 'Thanks.',
            'attachments' => [UploadedFile::fake()->create('invoice.pdf', 20, 'application/pdf')],
        ])->assertRedirect(route('admin.mail.folder', [$this->mailbox, 'sent']))->assertSessionHas('success');

        $this->assertSame(['a@example.com', 'b@example.com'], $this->client->sent['to']);
        $this->assertSame('Your order Bcc: evil@example.com', $this->client->sent['subject']);
        $this->assertCount(1, $this->client->sent['attachments']);
    }

    public function test_sending_rejects_bad_addresses_and_executables(): void
    {
        $this->actingAs($this->admin())->post(route('admin.mail.send'), [
            'mailbox_id' => $this->mailbox->id, 'to' => 'not-an-address', 'subject' => 'x', 'body' => 'x',
        ])->assertSessionHasErrors('to.0');

        $this->actingAs($this->admin())->post(route('admin.mail.send'), [
            'mailbox_id' => $this->mailbox->id, 'to' => 'a@example.com', 'subject' => 'x', 'body' => 'x',
            'attachments' => [UploadedFile::fake()->create('shell.php', 1, 'application/x-php')],
        ])->assertSessionHasErrors('attachments.0');

        $this->assertNull($this->client->sent);
    }

    public function test_a_forged_reply_header_is_rejected(): void
    {
        $this->actingAs($this->admin())->post(route('admin.mail.send'), [
            'mailbox_id' => $this->mailbox->id, 'to' => 'a@example.com', 'subject' => 'x', 'body' => 'x',
            'in_reply_to' => "<a@b>\r\nBcc: evil@example.com",
        ])->assertSessionHasErrors('in_reply_to');
    }

    public function test_reply_prefills_address_subject_and_quote(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.mail.compose', [$this->mailbox, 'folder' => 'inbox', 'uid' => 7, 'mode' => 'reply']))
            ->assertOk()
            ->assertSee('value="replies@example.com"', false)
            ->assertSee('Re: Hello from a customer')
            ->assertSee('&gt; Plain text', false);
    }

    public function test_trash_moves_first_and_only_trash_deletes_for_good(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.mail.move', [$this->mailbox, 'inbox', 7]), ['target' => 'trash'])
            ->assertRedirect();
        $this->assertSame(['inbox', 7, 'trash'], $this->client->moved);

        $this->actingAs($this->admin())->delete(route('admin.mail.destroy', [$this->mailbox, 7]))->assertRedirect();
        $this->assertSame(['trash', 7], $this->client->deleted);
    }

    public function test_an_account_with_a_wrong_password_is_not_saved(): void
    {
        $this->client->failWith = 'auth';

        $this->actingAs($this->admin())->post(route('admin.mail.accounts.store'), [
            'address' => 'info@shahebazar.com', 'name' => 'Info', 'password' => 'wrong',
        ])->assertSessionHas('error');

        $this->assertDatabaseMissing('mailboxes', ['address' => 'info@shahebazar.com']);
    }

    public function test_the_accounts_page_never_echoes_a_password(): void
    {
        $this->actingAs($this->admin())->get(route('admin.mail.accounts'))->assertOk()->assertDontSee('Mailbox#2026');
    }
}

class FakeMailboxClient extends MailboxClient
{
    public ?string $failWith = null;

    public ?array $sent = null;

    public ?array $moved = null;

    public ?array $deleted = null;

    private function guard(): void
    {
        if ($this->failWith) {
            throw new RuntimeException($this->failWith);
        }
    }

    public function __destruct() {}

    public function unreadCount(): int
    {
        $this->guard();

        return 1;
    }

    public function list(string $folder, int $page, int $perPage, ?string $search = null): array
    {
        $this->guard();

        return ['total' => 1, 'items' => [['uid' => 7, 'from' => 'Customer <c@example.com>', 'to' => 'sales@shahebazar.com', 'subject' => 'Hello from a customer', 'date' => now(), 'seen' => false]]];
    }

    public function read(string $folder, int $uid): ?array
    {
        $this->guard();

        return $uid !== 7 ? null : [
            'uid' => 7, 'subject' => 'Hello from a customer', 'date' => now(),
            'from' => [['name' => 'Customer', 'email' => 'c@example.com']],
            'reply_to' => [['name' => '', 'email' => 'replies@example.com']],
            'to' => [['name' => '', 'email' => 'sales@shahebazar.com']], 'cc' => [],
            'message_id' => '<m1@example.com>', 'references' => null,
            'text' => 'Plain text', 'html' => '<p>Hi</p><img src="https://t.test/x.png" onerror="alert(1)"><script>alert(1)</script>',
            'attachments' => [['number' => '2', 'filename' => 'a.pdf', 'size' => 2048, 'subtype' => 'PDF', 'encoding' => 3, 'charset' => null]],
        ];
    }

    public function attachment(string $folder, int $uid, string $number): ?array
    {
        return ['filename' => '../etc/passwd.html', 'content' => '<script>x</script>'];
    }

    public function move(string $folder, int $uid, string $target): void
    {
        $this->moved = [$folder, $uid, $target];
    }

    public function delete(string $folder, int $uid): void
    {
        $this->deleted = [$folder, $uid];
    }

    public function send(array $to, array $cc, string $subject, string $body, array $attachments = [], ?string $inReplyTo = null, ?string $references = null): bool
    {
        $this->sent = compact('to', 'cc', 'subject', 'body', 'attachments');

        return true;
    }
}
