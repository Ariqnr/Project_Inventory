<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Events\StockThresholdReached;
use App\Models\PickingList;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\PurchaseOrder;
use App\Models\Rack;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseOrderService;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InventorySeeder extends Seeder
{
    /**
     * Number of days of simulated stock movement history.
     */
    private const HISTORY_DAYS = 60;

    private int $purchaseOrderSequence = 0;

    /**
     * @var array<int, string>
     */
    private array $staffNames = [];

    /**
     * Seed racks, suppliers, products, 60 days of movement history,
     * production batches, putaway queue, picking lists, and PO pipeline.
     */
    public function run(): void
    {
        mt_srand(20261105);

        $this->staffNames = User::query()
            ->where('role', UserRole::WarehouseStaff->value)
            ->where('is_active', true)
            ->pluck('name')
            ->all() ?: ['Staff Gudang'];

        $racks = $this->seedRacks();
        $suppliers = $this->seedSuppliers();
        $productRates = $this->seedProducts($suppliers, $racks);

        foreach ($productRates as $sku => $dailyRate) {
            $product = Product::query()->with('supplier')->where('sku', $sku)->firstOrFail();

            if (! $product->stockMovements()->exists()) {
                $this->seedMovementHistory($product, $dailyRate);
            }
        }

        $this->seedWmsBatchesAndPickingLists($racks);

        Product::query()
            ->with('supplier')
            ->lowStock()
            ->orderBy('id')
            ->get()
            ->each(fn (Product $product) => StockThresholdReached::dispatch($product));

        $this->seedPurchaseOrderPipeline();
    }

    /**
     * Seed 10 Racks across 5 aisles in Finished Goods Warehouse.
     *
     * @return array<string, Rack>
     */
    private function seedRacks(): array
    {
        $racksData = [
            ['code' => 'RAK-A01-L1', 'aisle' => 'Lorong A — Broadband & Fiber Optik', 'level' => 1, 'max_capacity' => 600, 'used_capacity' => 340],
            ['code' => 'RAK-A01-L2', 'aisle' => 'Lorong A — Broadband & Fiber Optik', 'level' => 2, 'max_capacity' => 500, 'used_capacity' => 500],
            ['code' => 'RAK-A02-L1', 'aisle' => 'Lorong A — Broadband & Fiber Optik', 'level' => 1, 'max_capacity' => 800, 'used_capacity' => 290],
            ['code' => 'RAK-B01-L1', 'aisle' => 'Lorong B — Smart Energy & KWh Meter', 'level' => 1, 'max_capacity' => 600, 'used_capacity' => 220],
            ['code' => 'RAK-B01-L2', 'aisle' => 'Lorong B — Smart Energy & KWh Meter', 'level' => 2, 'max_capacity' => 600, 'used_capacity' => 185],
            ['code' => 'RAK-C01-L1', 'aisle' => 'Lorong C — Smart City, IoT & PJUTS', 'level' => 1, 'max_capacity' => 400, 'used_capacity' => 140],
            ['code' => 'RAK-C01-L2', 'aisle' => 'Lorong C — Smart City, IoT & PJUTS', 'level' => 2, 'max_capacity' => 400, 'used_capacity' => 160],
            ['code' => 'RAK-D01-L1', 'aisle' => 'Lorong D — Smart Card, EDC & Modul PCB', 'level' => 1, 'max_capacity' => 1000, 'used_capacity' => 410],
            ['code' => 'RAK-D01-L2', 'aisle' => 'Lorong D — Smart Card, EDC & Modul PCB', 'level' => 2, 'max_capacity' => 1000, 'used_capacity' => 520],
            ['code' => 'RAK-E01-L1', 'aisle' => 'Lorong E — Logistik, Kabel & Kemasan', 'level' => 1, 'max_capacity' => 1500, 'used_capacity' => 780],
        ];

        $racks = [];
        foreach ($racksData as $rackData) {
            $racks[$rackData['code']] = Rack::query()->updateOrCreate(
                ['code' => $rackData['code']],
                $rackData
            );
        }

        return $racks;
    }

    /**
     * Divisi Produksi & Mitra Supplier Manufaktur.
     *
     * @return array<string, Supplier>
     */
    private function seedSuppliers(): array
    {
        $suppliersData = [
            ['code' => 'DIV-PRD-FO', 'name' => 'Divisi Produksi Broadband & Fiber Optik', 'email' => 'produksi.optik@autoinventory.local', 'phone' => '022-5201501', 'address' => 'Kompleks Pabrik Gedung A, Jl. Moch. Toha No. 77, Bandung', 'lead_time_days' => 3],
            ['code' => 'DIV-PRD-ENR', 'name' => 'Divisi Manufaktur Smart Energy & Meter', 'email' => 'smartenergy@autoinventory.local', 'phone' => '022-5201502', 'address' => 'Kompleks Pabrik Gedung B, Jl. Moch. Toha No. 77, Bandung', 'lead_time_days' => 4],
            ['code' => 'DIV-PRD-IOT', 'name' => 'Divisi Produksi Smart City, PJUTS & IoT', 'email' => 'iot.pjuts@autoinventory.local', 'phone' => '022-5201503', 'address' => 'Kompleks Produksi Palasari, Jl. Palasari, Bandung', 'lead_time_days' => 4],
            ['code' => 'DIV-PRD-CRD', 'name' => 'Lini Produksi Smart Card & Terminal EDC', 'email' => 'smartcard@autoinventory.local', 'phone' => '022-5201504', 'address' => 'Kompleks Pabrik Gedung C, Jl. Moch. Toha No. 77, Bandung', 'lead_time_days' => 2],
            ['code' => 'SUP-PCB-BDG', 'name' => 'PT Mitra Elektronik & Sub-Assembly PCB', 'email' => 'supply@mitra-pcb.co.id', 'phone' => '022-7319988', 'address' => 'Jl. Soekarno Hatta No. 418, Kota Bandung', 'lead_time_days' => 3],
            ['code' => 'SUP-OPT-JKT', 'name' => 'PT Nusantara Fiber Optik Komponen', 'email' => 'order@nusantarafiber.co.id', 'phone' => '021-55891234', 'address' => 'Kawasan Industri Jababeka Blok C-12, Cikarang, Bekasi', 'lead_time_days' => 3],
            ['code' => 'SUP-BAT-SBY', 'name' => 'PT Surya Baterai Litium Indonesia', 'email' => 'po@suryabaterai.co.id', 'phone' => '031-8432211', 'address' => 'Kawasan Industri Rungkut SIER, Surabaya', 'lead_time_days' => 5],
            ['code' => 'SUP-PKG-BDG', 'name' => 'CV Priangan Kemasan & Barcode Industri', 'email' => 'sales@priangankemasan.id', 'phone' => '022-6031920', 'address' => 'Kawasan Industri Cimareme, Padalarang, Bandung Barat', 'lead_time_days' => 2],
        ];

        $suppliers = [];
        foreach ($suppliersData as $supplierData) {
            $suppliers[$supplierData['code']] = Supplier::query()->updateOrCreate(
                ['code' => $supplierData['code']],
                $supplierData
            );
        }

        return $suppliers;
    }

    /**
     * Seed 41 products and return each product's simulated average daily consumption keyed by SKU.
     *
     * @param  array<string, Supplier>  $suppliers
     * @param  array<string, Rack>  $racks
     * @return array<string, float>
     */
    private function seedProducts(array $suppliers, array $racks): array
    {
        /**
         * Columns: SKU, name, unit, unit price, min safety stock, reorder qty, supplier code, avg daily out, current stock, rack code.
         *
         * @var array<int, array{0: string, 1: string, 2: string, 3: int, 4: int, 5: int, 6: string, 7: float, 8: int, 9: string}> $productsData
         */
        $productsData = [
            // 1. Produk Jadi Telekomunikasi & Fiber Optik (Lorong A)
            ['SKU-ONT-GPON4', 'Modem ONT GPON Dual-Band Wi-Fi 6 G400', 'unit', 485000, 40, 150, 'DIV-PRD-FO', 12.0, 28, 'RAK-A01-L1'],
            ['SKU-ODP-16C', 'Optical Distribution Point (ODP) Solid 16 Core', 'unit', 620000, 25, 80, 'DIV-PRD-FO', 4.5, 68, 'RAK-A01-L1'],
            ['SKU-ODC-144', 'Optical Distribution Cabinet (ODC) 144 Core Outdoor', 'unit', 8750000, 4, 12, 'DIV-PRD-FO', 0.4, 9, 'RAK-A01-L2'],
            ['SKU-SPL-1X8', 'Passive PLC Splitter Modular 1:8 SC/UPC', 'pcs', 145000, 30, 100, 'DIV-PRD-FO', 5.2, 22, 'RAK-A02-L1'],
            ['SKU-PTC-SC3M', 'Patchcord Fiber Optic Simplex SC/UPC 3 Meter', 'pcs', 38000, 80, 250, 'DIV-PRD-FO', 14.0, 190, 'RAK-A02-L1'],
            ['SKU-ROS-2P', 'Roset Optik Indoor FTTH 2 Port Adapter SC', 'pcs', 24000, 60, 200, 'DIV-PRD-FO', 9.5, 145, 'RAK-A02-L1'],

            // 2. Produk Jadi Smart Energy & KWh Meter (Lorong B)
            ['SKU-KWH-1P', 'Smart KWh Meter AMI 1-Phase 230V 5(60)A', 'unit', 740000, 35, 120, 'DIV-PRD-ENR', 9.0, 24, 'RAK-B01-L1'],
            ['SKU-KWH-3P', 'Smart KWh Meter AMI 3-Phase 400V Industri', 'unit', 2650000, 15, 50, 'DIV-PRD-ENR', 2.4, 38, 'RAK-B01-L1'],
            ['SKU-MDM-AMR', 'Modem Seluler AMR/AMI RS-485 LTE Gateway', 'unit', 1350000, 15, 45, 'DIV-PRD-ENR', 2.1, 32, 'RAK-B01-L1'],
            ['SKU-DCU-PLN', 'Data Concentrator Unit (DCU) Gardu Distribusi', 'unit', 6400000, 5, 15, 'DIV-PRD-ENR', 0.35, 8, 'RAK-B01-L2'],
            ['SKU-BOX-APP', 'Box Panel APP Pengukuran Listrik Outdoor IP65', 'unit', 1150000, 12, 40, 'DIV-PRD-ENR', 1.8, 9, 'RAK-B01-L2'],
            ['SKU-CNV-LPG', 'Converter Kit Jaringan Gas & Kompor Induksi', 'set', 890000, 20, 60, 'DIV-PRD-ENR', 2.2, 44, 'RAK-B01-L2'],

            // 3. Produk Jadi Smart City, IoT & PJU Tenaga Surya (Lorong C)
            ['SKU-PJU-60W', 'Lampu PJU Tenaga Surya (PJUTS) All-in-One 60W', 'unit', 4850000, 15, 40, 'DIV-PRD-IOT', 2.8, 11, 'RAK-C01-L1'],
            ['SKU-PJU-90W', 'Lampu PJU Tenaga Surya (PJUTS) All-in-One 90W', 'unit', 6250000, 10, 30, 'DIV-PRD-IOT', 1.5, 24, 'RAK-C01-L1'],
            ['SKU-PV-150W', 'Modul Panel Surya Monocrystalline 150Wp', 'unit', 1250000, 20, 60, 'DIV-PRD-IOT', 3.0, 48, 'RAK-C01-L1'],
            ['SKU-BAT-LFP', 'Battery Pack LiFePO4 12.8V 50Ah BMS Terintegrasi', 'unit', 3400000, 12, 35, 'SUP-BAT-SBY', 2.0, 9, 'RAK-C01-L2'],
            ['SKU-SCC-MPPT', 'Solar Charge Controller MPPT 20A IoT Telemetry', 'unit', 980000, 15, 50, 'DIV-PRD-IOT', 2.4, 34, 'RAK-C01-L2'],
            ['SKU-SWM-IOT', 'Smart Water Meter Ultrasonic LoRaWAN DN20', 'unit', 1450000, 20, 60, 'DIV-PRD-IOT', 2.6, 42, 'RAK-C01-L2'],
            ['SKU-CCTV-AI', 'IP Camera CCTV Outdoor AI Traffic Analytics', 'unit', 3750000, 8, 25, 'DIV-PRD-IOT', 0.9, 17, 'RAK-C01-L2'],

            // 4. Produk Jadi Smart Card, Mesin EDC & Terminal (Lorong D)
            ['SKU-CRD-NFC', 'Kartu Cerdas (Smart Card) Chip EMV & NFC (Box 500)', 'box', 2250000, 15, 50, 'DIV-PRD-CRD', 3.5, 36, 'RAK-D01-L1'],
            ['SKU-CRD-SIM', 'Kartu USIM 5G Telekomunikasi Seluler (Box 1000)', 'box', 3800000, 10, 40, 'DIV-PRD-CRD', 2.0, 28, 'RAK-D01-L1'],
            ['SKU-EDC-AND', 'Terminal Mesin EDC Smart POS Android 4G NFC', 'unit', 2450000, 20, 60, 'DIV-PRD-CRD', 3.8, 16, 'RAK-D01-L1'],
            ['SKU-KSK-32', 'Anjungan Mandiri E-Kiosk Touchscreen 32 Inch', 'unit', 18500000, 2, 6, 'DIV-PRD-CRD', 0.1, 4, 'RAK-D01-L1'],

            // 5. Sub-Assembly & Modul Elektronik Produksi (Lorong D Tingkat 2)
            ['SKU-PCB-ONT', 'Mainboard PCB Assembly ONT GPON Dual-Band', 'pcs', 210000, 50, 150, 'SUP-PCB-BDG', 8.5, 110, 'RAK-D01-L2'],
            ['SKU-PCB-KWH', 'Mainboard PCB Metrology Smart KWh Meter', 'pcs', 185000, 40, 120, 'SUP-PCB-BDG', 6.5, 92, 'RAK-D01-L2'],
            ['SKU-ADP-12V', 'Switching Power Adaptor 12V 1.5A SNI untuk ONT', 'pcs', 42000, 60, 200, 'SUP-PCB-BDG', 11.0, 48, 'RAK-D01-L2'],
            ['SKU-SFP-10G', 'Optical Transceiver Module SFP+ 10Gbps 10km', 'pcs', 460000, 20, 60, 'SUP-OPT-JKT', 2.8, 45, 'RAK-D01-L2'],
            ['SKU-ANT-5DB', 'Antena Eksternal Omni MIMO Dual-Band 5dBi', 'pcs', 28000, 80, 250, 'SUP-PCB-BDG', 10.0, 165, 'RAK-D01-L2'],
            ['SKU-LCD-MTR', 'Modul Layar LCD Backlight Segmen KWh Meter', 'pcs', 55000, 40, 120, 'SUP-PCB-BDG', 5.0, 74, 'RAK-D01-L2'],
            ['SKU-RLY-80A', 'Magnetic Latching Relay 80A Pemutus KWh Meter', 'pcs', 95000, 35, 100, 'SUP-PCB-BDG', 4.5, 29, 'RAK-D01-L2'],
            ['SKU-CAS-ABS', 'Enclosure Casing ABS Flame-Retardant V0 ONT', 'pcs', 34000, 70, 200, 'SUP-PCB-BDG', 9.0, 130, 'RAK-D01-L2'],

            // 6. Kabel, Kemasan & Pendukung Gudang Manufaktur (Lorong E)
            ['SKU-KBL-DROP', 'Kabel Fiber Optik Drop Core 1 Core Baja (Roll 1km)', 'roll', 850000, 20, 60, 'SUP-OPT-JKT', 3.2, 46, 'RAK-E01-L1'],
            ['SKU-KBL-LAN', 'Patch Cable UTP Cat6 RJ45 1.5 Meter (Pack 50)', 'pack', 425000, 15, 50, 'SUP-OPT-JKT', 2.5, 38, 'RAK-E01-L1'],
            ['SKU-BOX-ONT', 'Kardus Inner Box Cetak Offset ONT', 'pcs', 4500, 200, 800, 'SUP-PKG-BDG', 35.0, 520, 'RAK-E01-L1'],
            ['SKU-BOX-MTR', 'Kardus Master Carton Double Wall KWh Meter', 'pcs', 14500, 100, 400, 'SUP-PKG-BDG', 16.0, 240, 'RAK-E01-L1'],
            ['SKU-LBL-BC', 'Label Barcode Serial Number Thermal (Roll 2000)', 'roll', 75000, 25, 80, 'SUP-PKG-BDG', 4.5, 19, 'RAK-E01-L1'],
            ['SKU-STR-FLM', 'Stretch Film Wrapping Palet Gudang 50cm', 'roll', 98000, 25, 80, 'SUP-PKG-BDG', 5.0, 54, 'RAK-E01-L1'],
            ['SKU-PLT-HDPE', 'Pallet Gudang Heavy Duty HDPE Biru 120x100cm', 'pcs', 650000, 10, 30, 'SUP-PKG-BDG', 0.6, 26, 'RAK-E01-L1'],
            ['SKU-ESD-GLV', 'Sarung Tangan Anti-Statis (ESD) Perakitan (Box 50)', 'box', 135000, 15, 50, 'SUP-PKG-BDG', 2.4, 34, 'RAK-E01-L1'],
            ['SKU-SIL-GEL', 'Silica Gel Desiccant Pelindung Elektronik (Pack 500)', 'pack', 65000, 20, 60, 'SUP-PKG-BDG', 3.0, 48, 'RAK-E01-L1'],
            ['SKU-SEG-PLN', 'Segel Plastik Pengaman Nomor Seri KWh Meter (Box 500)', 'box', 180000, 15, 50, 'SUP-PKG-BDG', 2.2, 12, 'RAK-E01-L1'],
        ];

        $productRates = [];
        foreach ($productsData as [$sku, $name, $unit, $unitPrice, $safetyStock, $reorderQuantity, $supplierCode, $dailyRate, $currentStock, $rackCode]) {
            Product::query()->updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => $name,
                    'unit' => $unit,
                    'unit_price' => $unitPrice,
                    'current_stock' => $currentStock,
                    'min_safety_stock' => $safetyStock,
                    'reorder_quantity' => $reorderQuantity,
                    'supplier_id' => $suppliers[$supplierCode]->id,
                    'rack_id' => $racks[$rackCode]->id,
                    'warehouse_status' => 'Tersedia',
                ]
            );

            $productRates[$sku] = $dailyRate;
        }

        return $productRates;
    }

    /**
     * Seed Production Batches (Selesai Packing), Putaway Queue (Staging Area),
     * and Picking Lists (Surat Jalan / DO).
     *
     * @param  array<string, Rack>  $racks
     */
    private function seedWmsBatchesAndPickingLists(array $racks): void
    {
        $ont = Product::query()->where('sku', 'SKU-ONT-GPON4')->firstOrFail();
        $kwh1p = Product::query()->where('sku', 'SKU-KWH-1P')->firstOrFail();
        $pjuts60 = Product::query()->where('sku', 'SKU-PJU-60W')->firstOrFail();
        $edc = Product::query()->where('sku', 'SKU-EDC-AND')->firstOrFail();
        $odp16 = Product::query()->where('sku', 'SKU-ODP-16C')->firstOrFail();
        $smartCard = Product::query()->where('sku', 'SKU-CRD-NFC')->firstOrFail();

        $batches = [
            [
                'batch_code' => 'BATCH-PROD-2611-001',
                'barcode' => '8997001261101',
                'product_id' => $ont->id,
                'quantity' => 120,
                'production_line' => 'Lini Perakitan SMT-01 Broadband',
                'status' => 'selesai_packing',
            ],
            [
                'batch_code' => 'BATCH-PROD-2611-002',
                'barcode' => '8997001261102',
                'product_id' => $kwh1p->id,
                'quantity' => 80,
                'production_line' => 'Lini Kalibrasi Smart Meter Gedung B',
                'status' => 'selesai_packing',
            ],
            [
                'batch_code' => 'BATCH-PROD-2611-003',
                'barcode' => '8997001261103',
                'product_id' => $pjuts60->id,
                'quantity' => 30,
                'production_line' => 'Lini Integrasi PJUTS Gedung C',
                'status' => 'selesai_packing',
            ],
            [
                'batch_code' => 'BATCH-PROD-2611-004',
                'barcode' => '8997001261104',
                'product_id' => $odp16->id,
                'quantity' => 60,
                'production_line' => 'Lini Injeksi & Perakitan Optik Gedung A',
                'status' => 'diterima_gudang',
                'received_by' => $this->randomStaffName(),
                'received_at' => now()->subMinutes(45),
            ],
            [
                'batch_code' => 'BATCH-PROD-2611-005',
                'barcode' => '8997001261105',
                'product_id' => $edc->id,
                'quantity' => 45,
                'production_line' => 'Lini Perakitan Terminal EDC Gedung C',
                'status' => 'diterima_gudang',
                'received_by' => $this->randomStaffName(),
                'received_at' => now()->subMinutes(20),
            ],
            [
                'batch_code' => 'BATCH-PROD-2610-098',
                'barcode' => '8997001261098',
                'product_id' => $smartCard->id,
                'quantity' => 25,
                'production_line' => 'Lini Personalisasi Smart Card EMV',
                'status' => 'sudah_putaway',
                'received_by' => $this->randomStaffName(),
                'received_at' => now()->subHours(5),
                'allocated_rack_id' => $racks['RAK-D01-L1']->id,
                'allocated_at' => now()->subHours(4),
            ],
        ];

        foreach ($batches as $batchData) {
            ProductionBatch::query()->updateOrCreate(
                ['batch_code' => $batchData['batch_code']],
                $batchData
            );
        }

        $pickingLists = [
            [
                'document_number' => 'SJ-OUT-202611-001',
                'picking_date' => now()->toDateString(),
                'customer_name' => 'Distribusi Jaringan Akses — Regional Jawa Barat',
                'product_id' => $odp16->id,
                'requested_qty' => 20,
                'picked_qty' => 0,
                'status' => 'menunggu_picking',
            ],
            [
                'document_number' => 'SJ-OUT-202611-002',
                'picking_date' => now()->toDateString(),
                'customer_name' => 'Distribusi Unit Induk Kelistrikan — Area Bandung',
                'product_id' => $kwh1p->id,
                'requested_qty' => 15,
                'picked_qty' => 0,
                'status' => 'menunggu_picking',
            ],
            [
                'document_number' => 'SJ-OUT-202611-003',
                'picking_date' => now()->toDateString(),
                'customer_name' => 'Proyek Penerangan Jalan Umum Daerah (PJUTS)',
                'product_id' => Product::query()->where('sku', 'SKU-PJU-90W')->firstOrFail()->id,
                'requested_qty' => 8,
                'picked_qty' => 0,
                'status' => 'menunggu_picking',
            ],
            [
                'document_number' => 'SJ-OUT-202611-004',
                'picking_date' => now()->subDay()->toDateString(),
                'customer_name' => 'Distribusi Perbankan Regional VI (Rollout EDC)',
                'product_id' => $edc->id,
                'requested_qty' => 20,
                'picked_qty' => 0,
                'status' => 'tertunda_selisih_stok',
                'discrepancy_note' => 'Fisik unit di RAK-D01-L1 hanya tersedia 16 unit (kurang 4 unit dari dokumen DO). Menunggu investigasi Supervisor.',
                'picked_by' => $this->randomStaffName(),
            ],
            [
                'document_number' => 'SJ-OUT-202611-000',
                'picking_date' => now()->subDay()->toDateString(),
                'customer_name' => 'Distribusi Layanan Telekomunikasi Witel Bandung',
                'product_id' => $smartCard->id,
                'requested_qty' => 10,
                'picked_qty' => 10,
                'status' => 'selesai_siap_kirim',
                'picked_by' => $this->randomStaffName(),
                'completed_at' => now()->subHours(6),
            ],
        ];

        foreach ($pickingLists as $pickingData) {
            PickingList::query()->updateOrCreate(
                ['document_number' => $pickingData['document_number']],
                $pickingData
            );
        }
    }

    /**
     * Simulate the movement history backwards from the current stock so the ledger always
     * reconciles to `current_stock` and never goes negative. Restocks become completed POs.
     */
    private function seedMovementHistory(Product $product, float $dailyRate): void
    {
        $leadTimeDays = $product->supplier?->lead_time_days ?? 3;
        $restockCeiling = $product->min_safety_stock + $product->reorder_quantity * 1.2;
        $balance = $product->current_stock;
        $movements = [];

        for ($daysAgo = 0; $daysAgo < self::HISTORY_DAYS; $daysAgo++) {
            $day = now()->subDays($daysAgo)->startOfDay();
            $outQuantity = $this->dailyOutQuantity($dailyRate, $day);
            $balanceBefore = $balance + $outQuantity;

            if ($outQuantity > 0) {
                $outAt = $daysAgo === 0
                    ? now()->subMinutes(mt_rand(5, 120))
                    : $day->copy()->setTime(mt_rand(10, 16), mt_rand(0, 59));

                $movements[] = $this->movementRow($product->id, 'out', $outQuantity, $this->outReference($product, $outAt), $outAt);
            }

            if ($daysAgo >= 5 && $balanceBefore > $restockCeiling) {
                $receivedAt = $day->copy()->setTime(8, mt_rand(0, 59));
                $poNumber = $this->createCompletedPurchaseOrder($product, $product->reorder_quantity, $receivedAt, $leadTimeDays);

                $movements[] = $this->movementRow($product->id, 'in', $product->reorder_quantity, "Penerimaan Batch/PO {$poNumber} — oleh {$this->randomStaffName()}", $receivedAt);
                $balanceBefore -= $product->reorder_quantity;
            }

            $balance = $balanceBefore;
        }

        if ($balance > 0) {
            $openingAt = now()->subDays(self::HISTORY_DAYS)->setTime(7, 30);
            $movements[] = $this->movementRow($product->id, 'in', $balance, 'SALDO-AWAL-STOCK-OPNAME', $openingAt);
        }

        foreach (array_chunk($movements, 500) as $chunk) {
            DB::table('stock_movements')->insert($chunk);
        }
    }

    /**
     * Daily outbound quantity with weekday/weekend seasonality, noise and occasional demand spikes.
     */
    private function dailyOutQuantity(float $dailyRate, CarbonInterface $day): int
    {
        $dayFactor = $day->isWeekend() ? 0.45 : 1.22;
        $expected = $dailyRate * $dayFactor * (0.6 + $this->random() * 0.8);

        if ($this->random() < 0.05) {
            $expected *= 2.5;
        }

        return (int) floor($expected + $this->random());
    }

    private function createCompletedPurchaseOrder(Product $product, int $quantity, CarbonInterface $receivedAt, int $leadTimeDays): string
    {
        $createdAt = $receivedAt->copy()->subDays(max(1, $leadTimeDays))->setTime(7, mt_rand(0, 30));
        $approvedAt = $createdAt->copy()->addMinutes(mt_rand(30, 300));
        $poNumber = 'PO-'.$createdAt->format('Ymd').'-'.str_pad((string) ++$this->purchaseOrderSequence, 4, '0', STR_PAD_LEFT);
        $subtotal = round($quantity * (float) $product->unit_price, 2);

        $purchaseOrderId = DB::table('purchase_orders')->insertGetId([
            'po_number' => $poNumber,
            'supplier_id' => $product->supplier_id,
            'status' => 'completed',
            'total_amount' => $subtotal,
            'notes' => "Auto-generated Order Produksi/Pengadaan: stok {$product->name} ({$product->sku}) mencapai batas safety stock.",
            'approved_at' => $approvedAt,
            'completed_at' => $receivedAt,
            'created_at' => $createdAt,
            'updated_at' => $receivedAt,
        ]);

        DB::table('purchase_order_items')->insert([
            'purchase_order_id' => $purchaseOrderId,
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->unit_price,
            'subtotal' => $subtotal,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        return $poNumber;
    }

    /**
     * Seed POs currently in progress (approved, sent, cancelled) alongside the auto-generated drafts.
     */
    private function seedPurchaseOrderPipeline(): void
    {
        $purchaseOrderService = app(PurchaseOrderService::class);

        $pipeline = [
            ['skus' => ['SKU-PCB-ONT', 'SKU-ADP-12V'], 'status' => 'approved', 'days_ago' => 1, 'notes' => 'Reorder Mainboard PCB & Adaptor ONT — DIR mendekati lead time perakitan (3 hari).'],
            ['skus' => ['SKU-BOX-ONT', 'SKU-LBL-BC'], 'status' => 'sent', 'days_ago' => 1, 'notes' => 'Reorder kardus inner box ONT & label barcode untuk batch produksi akhir bulan.'],
            ['skus' => ['SKU-PTC-SC3M'], 'status' => 'sent', 'days_ago' => 2, 'notes' => 'Reorder patchcord fiber optik — burn rate pengiriman meningkat.'],
            ['skus' => ['SKU-KBL-DROP'], 'status' => 'cancelled', 'days_ago' => 9, 'notes' => 'Dibatalkan: penyesuaian spesifikasi teknis proyek FTTH.'],
        ];

        foreach ($pipeline as $entry) {
            $products = Product::query()->whereIn('sku', $entry['skus'])->get();
            $purchaseOrder = $purchaseOrderService->generateDraftPo($products->first()->supplier_id, $products->all(), $entry['notes']);

            match ($entry['status']) {
                'approved' => $purchaseOrderService->approveDraftPo($purchaseOrder),
                'sent' => $purchaseOrderService->markAsSent($purchaseOrderService->approveDraftPo($purchaseOrder)),
                'cancelled' => $purchaseOrderService->cancelPo($purchaseOrder),
            };

            $createdAt = now()->subDays($entry['days_ago'])->setTime(9, mt_rand(0, 59));

            PurchaseOrder::query()->whereKey($purchaseOrder->id)->update([
                'created_at' => $createdAt,
                'approved_at' => $entry['status'] === 'cancelled' ? null : $createdAt->copy()->addHours(2),
            ]);
        }
    }

    private function outReference(Product $product, CarbonInterface $at): string
    {
        $prefixes = ['SJ-OUT', 'DO-DIST', 'SJ-PROYEK', 'WO-PROD', 'DO-REG'];
        $prefix = $prefixes[array_rand($prefixes)];

        return "{$prefix}-{$at->format('md')}-".mt_rand(100, 999)." — oleh {$this->randomStaffName()}";
    }

    private function randomStaffName(): string
    {
        return $this->staffNames[mt_rand(0, count($this->staffNames) - 1)];
    }

    /**
     * @return array{product_id: int, type: string, quantity: int, reference_note: string, created_at: CarbonInterface, updated_at: CarbonInterface}
     */
    private function movementRow(int $productId, string $type, int $quantity, string $referenceNote, CarbonInterface $at): array
    {
        return [
            'product_id' => $productId,
            'type' => $type,
            'quantity' => $quantity,
            'reference_note' => $referenceNote,
            'created_at' => $at,
            'updated_at' => $at,
        ];
    }

    private function random(): float
    {
        return mt_rand() / mt_getrandmax();
    }
}
