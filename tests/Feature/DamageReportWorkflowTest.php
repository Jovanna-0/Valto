<?php

namespace Tests\Feature;

use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use App\Enums\ItemStatus;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// damage report workflow tests
class DamageReportWorkflowTest extends TestCase
{
    use RefreshDatabase;

    // minor damage keeps item available
    public function test_minor_damage_uploads_photo_and_keeps_item_available(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('s3');

        $kmbdMember = User::where('email', 'member@kmbd.test')->firstOrFail();
        $projector = Item::where('name', 'Epson HD Projector')->firstOrFail();

        $this->actingAs($kmbdMember)
            ->post(route('damage-reports.store'), [
                'item_id' => $projector->id,
                'severity' => DamageSeverity::Minor->value,
                'description' => 'Small scratch on carrying bag.',
                'photo' => UploadedFile::fake()->image('scratch.jpg'),
            ])
            ->assertRedirect(route('damage-reports.index'));

        $report = DamageReport::where('item_id', $projector->id)->firstOrFail();
        Storage::disk('s3')->assertExists($report->photo_path);
        $this->assertSame(ItemStatus::Available, $projector->fresh()->status);
    }

    // moderate damage sets maintenance and flashes warning
    public function test_moderate_damage_flips_item_to_maintenance_and_warns_about_upcoming_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('s3');

        $himtiMember = User::where('email', 'member@himti.test')->firstOrFail();
        $paSystem = Item::where('name', 'Portable PA Sound System')->firstOrFail();

        $this->actingAs($himtiMember)
            ->post(route('damage-reports.store'), [
                'item_id' => $paSystem->id,
                'severity' => DamageSeverity::Moderate->value,
                'description' => 'Speaker stand lock is loose.',
            ])
            ->assertRedirect(route('damage-reports.index'))
            ->assertSessionHas('warning');

        $this->assertSame(ItemStatus::Maintenance, $paSystem->fresh()->status);
    }

    // item stays blocked until all blocking reports are resolved
    public function test_severe_and_moderate_multi_report_resolution_keeps_item_blocked_until_all_resolved(): void
    {
        $this->seed(DatabaseSeeder::class);

        $himtiAdmin = User::where('email', 'admin@himti.test')->firstOrFail();
        $kmbdAdmin = User::where('email', 'admin@kmbd.test')->firstOrFail();
        $projector = Item::where('name', 'Epson HD Projector')->firstOrFail();

        // add moderate and severe reports
        $this->actingAs($himtiAdmin)->post(route('damage-reports.store'), [
            'item_id' => $projector->id,
            'severity' => DamageSeverity::Moderate->value,
            'description' => 'HDMI port flickers.',
        ]);
        $this->assertSame(ItemStatus::Maintenance, $projector->fresh()->status);

        $this->actingAs($himtiAdmin)->post(route('damage-reports.store'), [
            'item_id' => $projector->id,
            'severity' => DamageSeverity::Severe->value,
            'description' => 'Lamp burned out completely.',
        ]);
        $this->assertSame(ItemStatus::Damaged, $projector->fresh()->status);

        $severeReport = DamageReport::where('item_id', $projector->id)
            ->where('severity', DamageSeverity::Severe)->firstOrFail();
        $moderateReport = DamageReport::where('item_id', $projector->id)
            ->where('severity', DamageSeverity::Moderate)->firstOrFail();

        // other org admin cannot resolve
        $this->actingAs($kmbdAdmin)->patch(route('damage-reports.resolve', $severeReport))->assertForbidden();

        // resolving severe drops status to maintenance
        $this->actingAs($himtiAdmin)->patch(route('damage-reports.resolve', $severeReport), [
            'resolution_notes' => 'Replaced lamp.',
        ])->assertSessionHas('success');
        $this->assertSame(DamageReportStatus::Resolved, $severeReport->fresh()->status);
        $this->assertSame(ItemStatus::Maintenance, $projector->fresh()->status);

        // resolving moderate restores available status
        $this->actingAs($himtiAdmin)->patch(route('damage-reports.resolve', $moderateReport), [
            'resolution_notes' => 'Fixed HDMI port.',
        ])->assertSessionHas('success');
        $this->assertSame(ItemStatus::Available, $projector->fresh()->status);
    }
}
