<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdf_report_is_downloaded_directly(): void
    {
        $admin = User::create([
            'name' => 'Admin PDF',
            'email' => 'admin-pdf@kronika.test',
            'password' => 'password',
            'role' => 'admin',
            'account_type' => User::ACCOUNT_INTERNAL,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.reports.pdf', ['type' => 'articles']));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', (string) $response->getContent());
    }

    public function test_pdf_report_is_internal_only(): void
    {
        $external = User::create([
            'name' => 'Mitra PDF',
            'email' => 'mitra-pdf@kronika.test',
            'password' => 'password',
            'role' => 'editor',
            'account_type' => User::ACCOUNT_EXTERNAL,
            'organization_name' => 'Mitra',
            'is_active' => true,
        ]);

        $this->actingAs($external)->get(route('admin.reports.pdf'))->assertForbidden();
    }
}
