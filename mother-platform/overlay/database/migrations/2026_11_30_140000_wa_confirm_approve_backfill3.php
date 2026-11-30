<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\OrderConfirmReply;
use App\Support\OrderWaConfirm;
/**
 * Owner 30 Nov 2026 (asked in chat, 06:12): customers who already wrote "কনফার্ম করছি" last night, before the automatic approval rule went live, get the same treatment once:
 * the order is approved when it is call-eligible (AI Verified, still New, no payment / stock / margin / fraud / duplicate / blocked hold); old orders and delivery history do not matter,
 * and an approved order gets the usual order-details WhatsApp message once. Everything else stays New for staff with the reason on the order.
 * Looks only at confirmations of the last 24 hours. Runs once; never throws; rollback does nothing (an approval is a business action, undone by staff on the order).
 */
return new class extends Migration {
  public $withinTransaction = false;
  public function up(): void {
    try {
      if (!Schema::hasTable('order_activity_logs') || !Schema::hasTable('orders') || !method_exists(OrderConfirmReply::class, 'approveOnConfirm')) return;
      $ids = DB::table('order_activity_logs as l')->join('orders as o', 'o.id', '=', 'l.order_id')->where('l.action_type', 'customer_wa_confirmed')->where('l.created_at', '>=', now()->subHours(60))
        ->where('o.status', 'New')->whereNull('o.approved_at')->orderBy('o.id')->distinct()->limit(300)->pluck('o.id')->all();
      $ok = []; $held = [];
      foreach ($ids as $id) {
        try {
          $o = DB::table('orders')->find($id); if (!$o) continue;
          if (OrderConfirmReply::approveOnConfirm($o, 0, 'earlier confirm')) {
            $ok[] = (string)($o->invoice ?? $id);
            try { $cid = DB::table('order_whatsapp_confirmations')->where('order_id', $id)->where('confirmation_type', OrderWaConfirm::TYPE)->where('seq', 1)->where('send_status', 'QUEUED')->value('id'); if ($cid) OrderWaConfirm::send((int)$cid); } catch (\Throwable $e) { report($e); }
          } else $held[] = (string)($o->invoice ?? $id);
        } catch (\Throwable $e) { report($e); $held[] = (string)$id; }
      }
      DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>'Claude (owner request)', 'action'=>'order.wa_confirm_backfill3', 'subject'=>mb_substr('Earlier WhatsApp confirmations (60h, final rule): checked '.count($ids).', approved '.count($ok).' ['.implode(', ', $ok).'], left for staff '.count($held).' ['.implode(', ', $held).']', 0, 250), 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]);
    } catch (\Throwable $e) { report($e); }
  }
  public function down(): void {}
};
