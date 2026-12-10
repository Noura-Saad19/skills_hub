<?php

namespace Tests\Feature;

use App\Models\Message;
use Database\Seeders\LocalDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Required-field markers follow the validation rules, not the other way round.
 *
 * The rules are read out of the controller that serves each form, the fields are
 * read out of the rendered page, and the two are compared: every field the
 * request requires carries the red marker and the browser's own required flag,
 * and a marker sits on nothing else. Each form is read on its own, so a modal
 * that lives inside a list page (the category and skill edit dialogs) is checked
 * as strictly as a page that holds a single form.
 *
 * A field the person never fills in (a hidden id) is carried by the form and is
 * not expected to have a marker.
 */
class RequiredFieldMarkerTest extends TestCase
{
    use RefreshDatabase, Support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance('env', 'local');
        $this->seed(LocalDemoSeeder::class);
        $this->app->instance('env', 'testing');
    }

    public function test_every_required_field_carries_the_marker_and_nothing_else_does()
    {
        $admin = $this->makeUser('admin');
        $superadmin = $this->makeUser('superadmin');
        $message = Message::forceCreate([
            'name' => 'Test Sender',
            'email' => 'sender@example.test',
            'subject' => 'Hello',
            'body' => 'A question from the contact form.',
        ]);

        $adminPage = fn (string $url) => $this->actingAs($admin)->get($url);

        // Framework-owned rules (Fortify and the password broker) have no array in
        // this repo to read, so those three are listed from Laravel's own rules.
        $cases = [
            ['/register', $this->get('/register'), '/register',
                ['name', 'email', 'password', 'password_confirmation']],
            ['/login', $this->get('/login'), 'login', ['email', 'password']],
            ['/forgot-password', $this->get('/forgot-password'), 'forgot-password', ['email']],
            ['/reset-password/token', $this->get('/reset-password/a-test-token'), 'reset-password',
                ['email', 'password', 'password_confirmation']],
            ['/contact', $this->get('/contact'), 'contact/message/send',
                ['app/Http/Controllers/Web/ContactController.php', 'send']],

            ['/dashboard/categories', $adminPage('/dashboard/categories'), 'categories/store',
                ['app/Http/Controllers/Admin/AdminCatController.php', 'store']],
            ['/dashboard/categories', $adminPage('/dashboard/categories'), 'categories/update',
                ['app/Http/Controllers/Admin/AdminCatController.php', 'update']],
            ['/dashboard/skills', $adminPage('/dashboard/skills'), 'skills/store',
                ['app/Http/Controllers/Admin/AdminSkillController.php', 'store']],
            ['/dashboard/skills', $adminPage('/dashboard/skills'), 'skills/update',
                ['app/Http/Controllers/Admin/AdminSkillController.php', 'update']],
            ['/dashboard/exams/create', $adminPage('/dashboard/exams/create'), 'exams/store',
                ['app/Http/Controllers/Admin/AdminExamController.php', 'store']],
            ['/dashboard/exams/edit/1', $adminPage('/dashboard/exams/edit/1'), 'exams/update/1',
                ['app/Http/Controllers/Admin/AdminExamController.php', 'update']],
            ['/dashboard/exams/create-questions/1',
                $this->withSession(['current' => 'exam/1', 'prev' => 'exam/1'])
                    ->actingAs($admin)->get('/dashboard/exams/create-questions/1'),
                'store-questions/1',
                ['app/Http/Controllers/Admin/AdminExamController.php', 'storeQuestions']],
            ['/dashboard/exams/edit-questions/1/1', $adminPage('/dashboard/exams/edit-questions/1/1'),
                'update-questions/1/1',
                ['app/Http/Controllers/Admin/AdminExamController.php', 'updateQuestions']],
            ['/dashboard/profile', $adminPage('/dashboard/profile'), 'profile/update-info',
                ['app/Http/Controllers/Admin/AdminProfileController.php', 'updateInfo']],
            ['/dashboard/profile', $adminPage('/dashboard/profile'), 'profile/update-password',
                ['app/Http/Controllers/Admin/AdminProfileController.php', 'updatePassword']],
            ['/dashboard/messages/show/' . $message->id, $adminPage('/dashboard/messages/show/' . $message->id),
                'messages/response/' . $message->id,
                ['app/Http/Controllers/Admin/MessageController.php', 'response']],
            ['/dashboard/admins/create', $this->actingAs($superadmin)->get('/dashboard/admins/create'),
                'admins/store',
                ['app/Http/Controllers/Admin/AdminController.php', 'store']],
        ];

        foreach ($cases as [$page, $response, $action, $expected]) {
            // a path to a controller method, or the field names written out
            $required = str_contains($expected[0] ?? '', '.php')
                ? $this->requiredFromRules($expected[0], $expected[1])
                : $expected;

            $this->assertFormMarkers($response, $page, $action, $required);
        }
    }

    /**
     * The field names a controller method marks as required, with "confirmed"
     * expanded to the confirmation field it demands.
     */
    private function requiredFromRules(string $file, string $method): array
    {
        $source = file_get_contents(base_path($file));
        $this->assertNotFalse($source, "$file could not be read");

        $start = strpos($source, 'function ' . $method . '(');
        $this->assertNotFalse($start, "$file has no $method()");

        $next = preg_match('#\n    (public|protected|private) function#', $source, $m, PREG_OFFSET_CAPTURE, $start + 1)
            ? $m[0][1]
            : strlen($source);
        $body = substr($source, $start, $next - $start);

        $pairs = [];

        // 'field' => 'required|string', and $rules['field'] = 'required|...'
        preg_match_all("#['\"]([a-z0-9_]+)['\"]\s*=>\s*'([^']*)'#", $body, $stringRules, PREG_SET_ORDER);
        preg_match_all("#\\\$rules\['([a-z0-9_]+)'\]\s*=\s*'([^']*)'#", $body, $assignedRules, PREG_SET_ORDER);

        foreach (array_merge($stringRules, $assignedRules) as $pair) {
            $rules = explode('|', $pair[2]);

            if (!in_array('required', $rules, true)) {
                continue;
            }

            $pairs[] = $pair[1];

            if (in_array('confirmed', $rules, true)) {
                $pairs[] = $pair[1] . '_confirmation';
            }
        }

        // 'field' => ['required', Rule::exists(...)] carries the word in a list
        preg_match_all("#['\"]([a-z0-9_]+)['\"]\s*=>\s*\[#", $body, $listRules, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($listRules as $pair) {
            $chunk = substr($body, $pair[0][1], 300);

            if (preg_match("#['\"]required['\"]#", $chunk)) {
                $pairs[] = $pair[1][0];
            }
        }

        // 'field' => PasswordRules::rules(): the shared password policy, which
        // always carries required and confirmed
        preg_match_all("#['\"]([a-z0-9_]+)['\"]\s*=>\s*PasswordRules::rules\(\)#", $body, $sharedRules, PREG_SET_ORDER);

        foreach ($sharedRules as $pair) {
            $pairs[] = $pair[1];
            $pairs[] = $pair[1] . '_confirmation';
        }

        $this->assertNotEmpty($pairs, "$file::$method() reads as having no required fields");

        return array_values(array_unique($pairs));
    }

    private function assertFormMarkers($response, string $page, string $action, array $required): void
    {
        $response->assertOk();

        $form = $this->formFor($response->getContent(), $action, $page);
        $fields = $this->fields($form);
        $labels = $this->labels($form);

        $hidden = [];
        $visible = [];

        foreach ($fields as $field) {
            if ($field['hidden']) {
                $hidden[$field['name']] = true;
            } else {
                $visible[] = $field;
            }
        }

        foreach ($required as $name) {
            $matches = array_values(array_filter($visible, function ($field) use ($name) {
                return $field['name'] === $name || $field['name'] === $name . '[]';
            }));

            if ($matches === []) {
                $this->assertArrayHasKey($name, $hidden,
                    "$page: the form posting to $action has no field for $name");

                continue;
            }

            foreach ($matches as $field) {
                $this->assertTrue($labels[$field['id']] ?? false,
                    "$page: the label for $name has no required marker ($action)");
                $this->assertTrue($field['required'],
                    "$page: $name has no required attribute in the markup ($action)");
            }
        }

        // the other direction: a marker on something the request does not require
        foreach ($labels as $id => $marked) {
            if (!$marked) {
                continue;
            }

            $name = null;

            foreach ($fields as $field) {
                if ($field['id'] === $id) {
                    $name = $field['name'];
                    break;
                }
            }

            $this->assertNotNull($name, "$page: a required marker sits on a label with no field ($id)");

            $wanted = false;

            foreach ($required as $rule) {
                if ($name === $rule || $name === $rule . '[]') {
                    $wanted = true;
                    break;
                }
            }

            $this->assertTrue($wanted,
                "$page: $name carries a required marker but the request does not require it ($action)");
        }
    }

    private function formFor(string $html, string $action, string $page): string
    {
        preg_match_all('#<form\b([^>]*)>(.*?)</form>#s', $html, $forms, PREG_SET_ORDER);

        foreach ($forms as $form) {
            if (preg_match('#action="([^"]*)"#', $form[1], $found) && str_ends_with($found[1], $action)) {
                return $form[2];
            }
        }

        $this->fail("$page has no form posting to $action");
    }

    /** @return array<int, array{name: string, id: ?string, required: bool, hidden: bool}> */
    private function fields(string $form): array
    {
        preg_match_all('#<(input|select|textarea)\b([^>]*)>#i', $form, $tags, PREG_SET_ORDER);

        $fields = [];

        foreach ($tags as $tag) {
            if (!preg_match('#name="([^"]+)"#', $tag[2], $name)) {
                continue;
            }

            $fields[] = [
                'name' => $name[1],
                'id' => preg_match('#id="([^"]+)"#', $tag[2], $id) ? $id[1] : null,
                'required' => (bool) preg_match('#\srequired(?=[\s>/]|$)#', $tag[2]),
                'hidden' => (bool) preg_match('#type="hidden"#i', $tag[2]),
            ];
        }

        return $fields;
    }

    /** @return array<string, bool> label "for" => carries the marker */
    private function labels(string $form): array
    {
        preg_match_all('#<label\b([^>]*)>(.*?)</label>#s', $form, $labels, PREG_SET_ORDER);

        $map = [];

        foreach ($labels as $label) {
            if (!preg_match('#for="([^"]+)"#', $label[1], $for)) {
                continue;
            }

            // the file inputs carry two labels for the same id: the field's own
            // label and the "choose file" strip inside the custom control
            $map[$for[1]] = ($map[$for[1]] ?? false) || str_contains($label[2], 'text-danger');
        }

        return $map;
    }
}
