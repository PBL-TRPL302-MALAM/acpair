<?php

namespace App\Console\Commands;

use App\Support\AuditLogger;
use App\Support\OrderBroadcastService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ResetTeknisiStatusCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'teknisi:reset-offline {--dry-run : Tampilkan teknisi yang memenuhi syarat tanpa mengubah database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Mereset status_ketersediaan teknisi online menjadi offline jika tidak sedang menangani pesanan aktif';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $now = now();

        if ($isDryRun) {
            $eligible = DB::table('teknisi')
                ->select('id', 'nama')
                ->where('status_ketersediaan', 'online')
                ->whereNotExists(function ($query): void {
                    $query->select(DB::raw(1))
                        ->from('orders')
                        ->whereColumn('orders.teknisi_id', 'teknisi.id')
                        ->whereIn('orders.status', OrderBroadcastService::ACTIVE_ORDER_STATUSES);
                })
                ->orderBy('id')
                ->get();

            $this->info("[DRY-RUN] ({$now->format('Y-m-d H:i:s T')}) Ditemukan {$eligible->count()} teknisi online tanpa pesanan aktif.");

            foreach ($eligible as $row) {
                $this->line(" - Teknisi #{$row->id}: {$row->nama}");
            }

            return self::SUCCESS;
        }

        $result = DB::transaction(function () use ($now): array {
            $eligible = DB::table('teknisi')
                ->select('id', 'nama')
                ->where('status_ketersediaan', 'online')
                ->whereNotExists(function ($query): void {
                    $query->select(DB::raw(1))
                        ->from('orders')
                        ->whereColumn('orders.teknisi_id', 'teknisi.id')
                        ->whereIn('orders.status', OrderBroadcastService::ACTIVE_ORDER_STATUSES);
                })
                ->lockForUpdate()
                ->get();

            if ($eligible->isEmpty()) {
                return [
                    'updated_count' => 0,
                    'teknisi_ids' => [],
                ];
            }

            $teknisiIds = $eligible
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->values()
                ->all();

            $updatedCount = DB::table('teknisi')
                ->whereIn('id', $teknisiIds)
                ->where('status_ketersediaan', 'online')
                ->update([
                    'status_ketersediaan' => 'offline',
                ]);

            if ($updatedCount > 0) {
                AuditLogger::record(
                    aktorTipe: 'system',
                    aktorId: null,
                    aksi: 'auto_reset_status_teknisi_offline',
                    eventType: AuditLogger::EVENT_DATA_UPDATE,
                    objectType: 'teknisi',
                    objectId: count($teknisiIds) === 1 ? (string) $teknisiIds[0] : null,
                    result: AuditLogger::RESULT_SUCCESS,
                    statusCode: 200,
                    keterangan: "objek=teknisi; hasil=berhasil; ket=Reset otomatis status_ketersediaan {$updatedCount} teknisi dari online menjadi offline ({$now->format('Y-m-d H:i:s T')})",
                    details: [
                        'updated_count' => $updatedCount,
                        'teknisi_ids' => $teknisiIds,
                        'status_ketersediaan_from' => 'online',
                        'status_ketersediaan_to' => 'offline',
                        'excluded_active_order_statuses' => OrderBroadcastService::ACTIVE_ORDER_STATUSES,
                        'timezone' => config('app.timezone'),
                    ],
                    createdAt: $now
                );
            }

            return [
                'updated_count' => $updatedCount,
                'teknisi_ids' => $teknisiIds,
            ];
        });

        $updatedCount = $result['updated_count'];

        if ($updatedCount === 0) {
            $this->info("({$now->format('Y-m-d H:i:s T')}) Tidak ada teknisi online tanpa pesanan aktif yang perlu direset.");
        } else {
            $idsLabel = implode(', ', $result['teknisi_ids']);
            $this->info("({$now->format('Y-m-d H:i:s T')}) Berhasil mereset {$updatedCount} teknisi menjadi offline (ID: {$idsLabel}).");
        }

        return self::SUCCESS;
    }
}
