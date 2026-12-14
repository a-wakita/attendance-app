<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;
use App\Models\User;

class AttendanceClockTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_user_can_clock_in_only_once_per_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->post('/attendance',[
            'action' => 'clock_in',
        ]);

        $this->post('/attendance',[
            'action' => 'clock_in',
        ]);

        $this->assertDatabaseCount('attendance_records', 1);
    
            // 退勤打刻
        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        // 退勤後に出勤ボタンが表示されないことを確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('退勤済');
        $response->assertDontSee('value="clock_in"', false);
    }
    //ここまで出勤テスト

    //ここから退勤テスト
    public function test_user_can_clock_out_only_once_per_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->post('/attendance',[
            'action' => 'clock_in',
        ]);

        $this->post('/attendance',[
            'action' => 'clock_out',
        ]);
        
        $this->assertDatabaseHas('attendance_records',[
            'user_id' => $user->id,
            'date' => today()->toDateString(),
        ]);

        
        
        $attendance = \App\Models\AttendanceRecord::where('user_id' , $user->id)->first();

        $this->assertNotNull($attendance->clock_out);

        $firstClockout = $attendance->clock_out;
//テスト上の時間を進める
        $this->travel(1)->minutes();
//2回目の退勤
        $this->post('/attendance',[
            'action' => 'clock_out',
        ]);
        
        $attendance->refresh();

        $this->assertEquals($firstClockout, $attendance->clock_out);

    }
//ここまで退勤テスト

//ここから休憩テスト

    public function test_user_can_take_multiple_breaks_per_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        //出勤
        $this->post('/attendance',[
            'action' => 'clock_in',
        ]);

        //１回目の休憩

        $this->post('/attendance',[
            'action' => 'break_in',
        ]);

        //1回目の休憩から戻る

        $this->post('/attendance',[
            'action' => 'break_out'
        ]);

        //２回目の休憩

        $this->post('/attendance',[
            'action' => 'break_in',
        ]);

        //２回目の休憩から戻る

        $this->post('/attendance',[
            'action' => 'break_out',
        ]);

        //休憩が２件記録されて保存されているか確認する
               $this->assertDatabaseCount('break_times', 2);
               // 2回とも休憩終了時刻が記録されていることを確認
                $this->assertDatabaseCount('break_times', 2);

                $this->assertDatabaseMissing('break_times', [
                    'break_end' => null,
                ]);
    }
    //ここまで休憩テスト

    /**
     * 現在の日時が勤怠打刻画面に表示される
     */
    public function test_current_datetime_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->travelTo(
            \Carbon\Carbon::create(2026, 12, 13, 9, 30, 0)
        );

        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('2026年12月13日');
        $response->assertSee('09:30');

        $this->travelBack();
    }

    /**
 * 出勤前に勤務外と表示される
 */
    public function test_off_duty_status_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('勤務外');
    }

    /**
 * 出勤打刻後に出勤中と表示される
 */
    public function test_working_status_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('出勤中');
    }

/**
 * 休憩開始後に休憩中と表示される
 */
    public function test_on_break_status_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 休憩開始
        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩中');
    }
    
    /**
 * 退勤打刻後に退勤済と表示される
 */
    public function test_clocked_out_status_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 退勤
        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('退勤済');
    }

    /**
 * 出勤ボタンが正しく機能する
 */
    public function test_clock_in_button_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤ボタンが表示されていることを確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('value="clock_in"', false);

        // 出勤打刻
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 出勤後の画面を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('出勤中');
        $response->assertDontSee('value="clock_in"', false);
    }

    /**
 * 出勤打刻した時刻が勤怠一覧に表示される
 */
    public function test_clock_in_time_is_displayed_in_attendance_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // テスト上の日時を固定
        $this->travelTo(
            \Carbon\Carbon::create(2026, 12, 14, 9, 15, 0)
        );

        // 出勤打刻
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 勤怠一覧を表示
        $response = $this->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('09:15');

        $this->travelBack();
    }


    /**
 * 休憩入ボタンが正しく機能する
 */
    public function test_break_in_button_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 休憩入ボタンの表示を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('value="break_in"', false);

        // 休憩開始
        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        // 休憩開始後の画面を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('休憩中');
        $response->assertDontSee('value="break_in"', false);
    }

    /**
 * 休憩戻ボタンが正しく機能する
 */
    public function test_break_out_button_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 休憩開始
        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        // 休憩戻ボタンの表示を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('value="break_out"', false);

        // 休憩終了
        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        // 休憩終了後の画面を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('出勤中');
        $response->assertDontSee('value="break_out"', false);
    }


    /**
 * 休憩時間が勤怠一覧に正しく表示される
 */
    public function test_break_time_is_displayed_in_attendance_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->travelTo(
            \Carbon\Carbon::create(2026, 12, 14, 9, 0, 0)
        );

        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 休憩開始
        $this->travel(3)->hours();

        $this->post('/attendance', [
            'action' => 'break_in',
        ]);

        // 休憩終了
        $this->travel(1)->hours();

        $this->post('/attendance', [
            'action' => 'break_out',
        ]);

        // 退勤
        $this->travel(5)->hours();

        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        // 勤怠一覧を表示
        $response = $this->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('>1:00</p>', false);

        $this->travelBack();
    }

    /**
 * 退勤ボタンが正しく機能する
 */
    public function test_clock_out_button_works(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 出勤
        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 退勤ボタンの表示を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('value="clock_out"', false);

        // 退勤
        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        // 退勤後の画面を確認
        $response = $this->get('/attendance');

        $response->assertStatus(200);
        $response->assertSee('退勤済');
        $response->assertSee('お疲れ様でした。');
        $response->assertDontSee('value="clock_out"', false);
    }

    /**
 * 退勤時刻が勤怠一覧に正しく表示される
 */
    public function test_clock_out_time_is_displayed_in_attendance_list(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        // 09:00に出勤
        $this->travelTo(
            \Carbon\Carbon::create(2026, 12, 14, 9, 0, 0)
        );

        $this->post('/attendance', [
            'action' => 'clock_in',
        ]);

        // 18:00に退勤
        $this->travel(9)->hours();

        $this->post('/attendance', [
            'action' => 'clock_out',
        ]);

        // 勤怠一覧を表示
        $response = $this->get('/attendance/list');

        $response->assertStatus(200);
        $response->assertSee('>18:00</p>', false);

        $this->travelBack();
    }
}
//AttendanceClockTestクラス全体の終わり