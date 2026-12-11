<?php

namespace Database\Seeders;

use App\Enums\BorrowStatus;
use App\Enums\DamageReportStatus;
use App\Enums\DamageSeverity;
use App\Enums\ItemStatus;
use App\Enums\OrgRole;
use App\Models\BorrowRequest;
use App\Models\DamageReport;
use App\Models\Item;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Campus Organizations
        $himti = Organization::create([
            'name' => 'HIMTI',
            'slug' => 'himti',
            'description' => 'Computer Science Student Association',
        ]);

        $kmbd = Organization::create([
            'name' => 'KMBD',
            'slug' => 'kmbd',
            'description' => 'Buddhist Student Association',
        ]);

        $tfisc = Organization::create([
            'name' => 'TFISC',
            'slug' => 'tfisc',
            'description' => 'Teach For Indonesia Student Community',
        ]);

        // 2. Users (password for all accounts is "password")
        $himtiAdmin = User::factory()->create(['name' => 'HIMTI Admin', 'email' => 'admin@himti.test']);
        $himtiMember = User::factory()->create(['name' => 'HIMTI Member', 'email' => 'member@himti.test']);
        $kmbdAdmin = User::factory()->create(['name' => 'KMBD Admin', 'email' => 'admin@kmbd.test']);
        $kmbdMember = User::factory()->create(['name' => 'KMBD Member', 'email' => 'member@kmbd.test']);
        $tfiscAdmin = User::factory()->create(['name' => 'TFISC Admin', 'email' => 'admin@tfisc.test']);
        $tfiscMember = User::factory()->create(['name' => 'TFISC Member', 'email' => 'member@tfisc.test']);

        // 3. Attach Users to Organizations with Roles
        $himti->users()->attach([
            $himtiAdmin->id => ['role' => OrgRole::Admin->value],
            $himtiMember->id => ['role' => OrgRole::Member->value],
        ]);

        $kmbd->users()->attach([
            $kmbdAdmin->id => ['role' => OrgRole::Admin->value],
            $kmbdMember->id => ['role' => OrgRole::Member->value],
            // Multi-org test user: member of both HIMTI and kmbd
            $himtiMember->id => ['role' => OrgRole::Member->value],
        ]);

        $tfisc->users()->attach([
            $tfiscAdmin->id => ['role' => OrgRole::Admin->value],
            $tfiscMember->id => ['role' => OrgRole::Member->value],
        ]);

        // 4. Campus Equipment Items
        $paSystem = Item::create([
            'organization_id' => $himti->id,
            'name' => 'Portable PA Sound System',
            'category' => 'Audio',
            'description' => '15-inch powered speaker with tripod stand and cables.',
            'location' => 'OK Room',
            'condition_notes' => 'Good condition, includes power cord and AUX cable.',
            'status' => ItemStatus::Available,
        ]);

        $projector = Item::create([
            'organization_id' => $himti->id,
            'name' => 'Epson HD Projector',
            'category' => 'Electronics',
            'description' => '3600 lumens HDMI projector for seminars and workshops.',
            'location' => 'OK Room',
            'condition_notes' => 'Includes remote and 5m HDMI cable.',
            'status' => ItemStatus::Available,
        ]);

        $walkieTalkies = Item::create([
            'organization_id' => $himti->id,
            'name' => 'Walkie-Talkie Set A (4 pcs)',
            'category' => 'Communication',
            'description' => 'Set of 4 Baofeng handheld radios with charging docks.',
            'location' => 'OK Room',
            'condition_notes' => 'All 4 batteries hold full charge.',
            'status' => ItemStatus::Borrowed,
        ]);

        Item::create([
            'organization_id' => $kmbd->id,
            'name' => 'Foldable Canopy Tent 3x3m',
            'category' => 'Event Gear',
            'description' => 'White waterproof outdoor booth canopy.',
            'location' => 'GOR',
            'condition_notes' => 'Clean canvas, slight scratches on metal legs.',
            'status' => ItemStatus::Available,
        ]);

        $wirelessMics = Item::create([
            'organization_id' => $kmbd->id,
            'name' => 'Wireless Microphone Pair',
            'category' => 'Audio',
            'description' => 'Dual UHF handheld wireless microphones with receiver.',
            'location' => 'By Fishpond',
            'condition_notes' => 'Mic #2 has static interference; under repair.',
            'status' => ItemStatus::Maintenance,
        ]);

        $backdropFrame = Item::create([
            'organization_id' => $kmbd->id,
            'name' => 'Stage Backdrop Frame',
            'category' => 'Decorations',
            'description' => 'Adjustable 3x2.5m aluminum banner frame.',
            'location' => 'GOR',
            'condition_notes' => 'Complete with carrying bag.',
            'status' => ItemStatus::Available,
        ]);

        Item::create([
            'organization_id' => $tfisc->id,
            'name' => 'Acoustic Guitar Yamaha F310',
            'category' => 'Instruments',
            'description' => 'Standard acoustic guitar with soft gig bag.',
            'location' => 'LKC',
            'condition_notes' => 'Fresh strings installed recently.',
            'status' => ItemStatus::Available,
        ]);

        $audioMixer = Item::create([
            'organization_id' => $tfisc->id,
            'name' => 'Digital Audio Mixer 12-Ch',
            'category' => 'Audio',
            'description' => '12-channel mixer for live campus concerts.',
            'location' => 'LKC',
            'condition_notes' => 'Power input socket broken; do not borrow.',
            'status' => ItemStatus::Damaged,
        ]);

        // 5. Sample Borrow Requests
        // Pending request (for testing Incoming Approvals)
        BorrowRequest::create([
            'item_id' => $projector->id,
            'borrower_id' => $kmbdMember->id,
            'borrower_organization_id' => $kmbd->id,
            'start_date' => now()->addDays(3)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'purpose' => 'KMBD Leadership Seminar',
            'status' => BorrowStatus::Pending,
        ]);

        // Approved future request (for testing Date-Overlap Check)
        BorrowRequest::create([
            'item_id' => $paSystem->id,
            'borrower_id' => $tfiscMember->id,
            'borrower_organization_id' => $tfisc->id,
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(9)->toDateString(),
            'purpose' => 'Campus Acoustic Night',
            'status' => BorrowStatus::Approved,
            'approved_by' => $himtiAdmin->id,
        ]);

        // Borrowed & Overdue request (end_date was 2 days ago!)
        BorrowRequest::create([
            'item_id' => $walkieTalkies->id,
            'borrower_id' => $kmbdMember->id,
            'borrower_organization_id' => $kmbd->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->subDays(2)->toDateString(),
            'purpose' => 'Campus Orientation Week',
            'status' => BorrowStatus::Borrowed,
            'approved_by' => $himtiAdmin->id,
            'picked_up_at' => now()->subDays(5),
        ]);

        // Returned past request
        $returnedRequest = BorrowRequest::create([
            'item_id' => $backdropFrame->id,
            'borrower_id' => $himtiMember->id,
            'borrower_organization_id' => $himti->id,
            'start_date' => now()->subDays(12)->toDateString(),
            'end_date' => now()->subDays(10)->toDateString(),
            'purpose' => 'HIMTI Hackathon',
            'status' => BorrowStatus::Returned,
            'approved_by' => $kmbdAdmin->id,
            'picked_up_at' => now()->subDays(12),
            'returned_at' => now()->subDays(10),
        ]);

        // 6. Sample Damage Reports
        DamageReport::create([
            'item_id' => $wirelessMics->id,
            'borrow_request_id' => $returnedRequest->id,
            'reported_by' => $kmbdAdmin->id,
            'severity' => DamageSeverity::Moderate,
            'description' => 'Microphone #2 produces heavy static noise after use.',
            'status' => DamageReportStatus::Open,
        ]);

        DamageReport::create([
            'item_id' => $audioMixer->id,
            'borrow_request_id' => null,
            'reported_by' => $tfiscAdmin->id,
            'severity' => DamageSeverity::Severe,
            'description' => 'AC power port came loose and mixer does not power on.',
            'status' => DamageReportStatus::Open,
        ]);
    }
}



