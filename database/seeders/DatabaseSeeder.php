<?php

namespace Database\Seeders;

use App\Enum\Role;
use App\Interfaces\DuesPaymentInterface;
use App\Models\Announcement;
use App\Models\Church;
use App\Models\Dues;
use App\Models\Event;
use App\Models\Member;
use App\Models\Tithe;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/** An invented church to try the app with. Never run this on a real site: the passwords are public. */
class DatabaseSeeder extends Seeder
{
    public function run(DuesPaymentInterface $payments): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The demo data has public passwords, so it is not for a live site.');
        }

        $church = Church::create([
            'name' => 'Grace Chapel Demo', 'head_pastor' => 'Rev. Ama Mensah', 'phone_number' => '0240000000',
            'location' => 'Accra, Ghana', 'address' => '1 Example Street', 'email' => 'hello@example.com',
            'mission_statement' => 'To love God, serve our neighbours and grow together.',
            'tagline' => 'A place to belong',
            'about' => "We are a family church in the heart of Accra.\n\nWhoever you are, there is a seat for you here.",
            'service_times' => [
                ['day' => 'Sunday', 'time' => '09:00', 'name' => 'Family service'],
                ['day' => 'Wednesday', 'time' => '18:30', 'name' => 'Bible study'],
            ],
        ]);

        foreach (Role::cases() as $i => $role) {
            $user = User::factory()->for($church)->role($role)->create([
                'first_name' => ucfirst($role->value), 'last_name' => 'Demo', 'email' => "{$role->value}@example.com", 'phone_number' => "020000000$i",
            ]);
            $admin ??= $user;
        }
        Auth::setUser($admin);

        $names = [['Kwame', 'Adjei'], ['Abena', 'Sarpong'], ['Yaw', 'Darko'], ['Efua', 'Quaye'], ['Kojo', 'Antwi'], ['Adwoa', 'Frimpong'], ['Kwesi', 'Appiah'], ['Akua', 'Ofori']];
        $dues = Dues::create(['amount' => 120, 'year' => now()->year]);
        foreach ($names as $i => [$first, $last]) {
            $member = Member::factory()->create(['first_name' => $first, 'last_name' => $last, 'position' => $i === 1 ? 'Deacon' : 'Member']);
            foreach (range(1, now()->month) as $month) {
                Tithe::create(['user_id' => $admin->id, 'member_id' => $member->id, 'amount_paid' => 20 + 5 * (($i + $month) % 5), 'paid_on' => now()->setDate(now()->year, $month, 1)->toDateString()]);
            }
            if ($i % 4 !== 3) {
                $payments->create(['user_id' => $admin->id, 'member_id' => $member->id, 'dues_id' => $dues->id, 'amount_paid' => $i % 2 ? 60 : 120, 'paid_on' => now()->startOfYear()->toDateString()]);
            }
        }

        Event::create(['title' => 'Youth evening', 'description' => 'Music, food and a short talk.', 'location' => 'Church hall', 'starts_at' => now()->addWeek()->setTime(17, 0), 'ends_at' => now()->addWeek()->setTime(20, 0)]);
        Event::create(['title' => 'Community clean-up', 'description' => 'Bring gloves and a friend.', 'location' => 'Meet at the gate', 'starts_at' => now()->addWeeks(2)->setTime(8, 0)]);
        Announcement::create(['title' => 'Choir auditions', 'body' => 'All voices are welcome. Speak to the choir leader after the service.']);
    }
}
