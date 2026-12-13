<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\SanPhamController;
use App\Models\DanhMuc;
use App\Models\HocPhan;
use App\Models\SanPham;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase;

    private $disk;

    private array $data;

    private User $admin;

    private string $old;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['bookstore.upload.disk' => 'public']);
        $this->disk = Storage::fake('public');
        $this->old = 'products/'.str_repeat('a', 40).'.png';
        $this->admin = User::factory()->create(['vai_tro' => 'admin']);
        $this->actingAs($this->admin);
        $dm = DanhMuc::create(['ten' => 'Test', 'slug' => 'test']);
        $hp = HocPhan::create(['ten' => 'Test', 'ma_hoc_phan' => 'HP01', 'trang_thai' => 'hoat_dong']);
        $this->data = ['danh_muc_id' => $dm->id, 'ma_san_pham' => 'P1', 'ten' => 'Book', 'gia_ban' => 20000, 'trang_thai' => 'hoat_dong', 'so_luong_ton' => 0, 'hoc_phan_ids' => [$hp->id]];
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('book.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
    }

    private function product(): SanPham
    {
        $this->disk->put($this->old, 'original');
        $item = SanPham::create(collect($this->data)->except('hoc_phan_ids')->all() + ['slug' => 'book', 'hinh_anh' => $this->old]);
        $item->hocPhans()->sync($this->data['hoc_phan_ids']);

        return $item;
    }

    public function test_create_and_update_without_file_preserve_upload(): void
    {
        $this->post('/admin/san-pham', $this->data + ['hinh_anh' => $this->png()])->assertSessionHas('success');
        $p = SanPham::sole();
        $this->disk->assertExists($p->hinh_anh);
        $this->put('/admin/san-pham/'.$p->id, ['hinh_anh' => null, 'ten' => 'Revised'] + $this->data)->assertSessionHas('success');
        $this->assertSame($p->hinh_anh, $p->fresh()->hinh_anh);
        $this->assertSame('Revised', $p->fresh()->ten);
    }

    public function test_only_remove_old_file_after_commit(): void
    {
        $p = $this->product();
        DB::transaction(function () use ($p) {
            $this->put('/admin/san-pham/'.$p->id, $this->data + ['hinh_anh' => $this->png()])->assertSessionHas('success');
            $this->disk->assertExists($this->old);
        });
        $this->disk->assertMissing($this->old);
        $this->disk->assertExists($p->fresh()->hinh_anh);
    }

    public static function failures(): array
    {
        return [['create', 'insert', 'san_pham'], ['create', 'insert', 'san_pham_hoc_phan'], ['update', 'update', 'san_pham'], ['update', 'delete', 'san_pham_hoc_phan'], ['delete', 'delete', 'san_pham']];
    }

    #[DataProvider('failures')]
    public function test_failed_sql_preserves_files_and_pivots(string $op, string $event, string $table): void
    {
        $p = $op === 'create' ? null : $this->product();
        DB::statement("CREATE TRIGGER fail_write BEFORE $event ON $table BEGIN SELECT RAISE(ABORT, 'fixture'); END");
        $payload = ['ten' => 'Changed', 'hinh_anh' => $this->png()] + $this->data;
        if ($op === 'update') {
            $payload['hoc_phan_ids'] = [];
        }
        $this->withoutExceptionHandling();
        try {
            match ($op) {
                'create' => $this->post('/admin/san-pham', $payload),
                'update' => $this->put('/admin/san-pham/'.$p->id, $payload),
                'delete' => $this->delete('/admin/san-pham/'.$p->id),
            };
            $this->fail('Expected database failure');
        } catch (QueryException $e) {
            $this->assertStringContainsString('fixture', $e->getMessage());
        }
        $this->assertDatabaseCount('san_pham', $p ? 1 : 0);
        $this->assertDatabaseCount('san_pham_hoc_phan', $p ? 1 : 0);
        $this->assertSame($p ? [$this->old] : [], $this->disk->allFiles());
        if ($p) {
            $this->assertSame('Book', $p->fresh()->ten);
        }
    }

    public function test_delete_and_protect_stock_history(): void
    {
        $p = $this->product();
        $this->delete('/admin/san-pham/'.$p->id)->assertSessionHas('success');
        $this->assertDatabaseCount('san_pham_hoc_phan', 0);
        $this->disk->assertMissing($this->old);
        $this->post('/admin/san-pham', ['so_luong_ton' => 1, 'hinh_anh' => $this->png()] + $this->data)->assertSessionHas('success');
        $saved = SanPham::sole();
        $this->delete('/admin/san-pham/'.$saved->id)->assertSessionHas('error');
        $this->disk->assertExists($saved->hinh_anh);
        $this->assertSame(1, $saved->hocPhans()->count());
    }

    public function test_fk_failure_after_detach_rolls_back_and_retains_image(): void
    {
        $p = $this->product();
        DB::connection()->beforeExecuting(function ($sql) use ($p) {
            if (str_starts_with($sql, 'delete from "san_pham" ')) {
                DB::table('bien_dong_ton_kho')->insert(['san_pham_id' => $p->id, 'loai_bien_dong' => 'khoi_tao', 'so_luong_thay_doi' => 1, 'ton_truoc' => 0, 'ton_sau' => 1, 'ly_do' => 'fixture', 'ma_nghiep_vu' => 'fixture']);
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->delete('/admin/san-pham/'.$p->id);
            $this->fail('Expected foreign key restriction');
        } catch (QueryException $e) {
            $this->assertStringContainsString('FOREIGN KEY constraint failed', $e->getMessage());
        }
        $this->assertSame(1, $p->fresh()->hocPhans()->count());
        $this->disk->assertExists($this->old);
    }

    public function test_shared_and_unmanaged_files_are_not_removed(): void
    {
        $p = $this->product();
        $other = $p->replicate()->forceFill(['slug' => 'other', 'ma_san_pham' => 'P2']);
        $other->save();
        $this->delete('/admin/san-pham/'.$p->id)->assertSessionHas('success');
        $this->disk->assertExists($this->old);
        $this->disk->put('products/placeholder.png', 'shared');
        $other->update(['hinh_anh' => 'products/placeholder.png']);
        $this->delete('/admin/san-pham/'.$other->id)->assertSessionHas('success');
        $this->disk->assertExists('products/placeholder.png');
    }

    public function test_stale_model_cannot_select_file_for_cleanup(): void
    {
        $p = $this->product();
        $current = 'products/'.str_repeat('b', 40).'.png';
        $this->disk->put($current, 'newer');
        SanPham::whereKey($p->id)->update(['hinh_anh' => $current]);
        $request = Request::create('/admin/san-pham/'.$p->id, 'PUT', $this->data, [], ['hinh_anh' => $this->png()]);
        $request->setUserResolver(fn () => $this->admin);
        app(SanPhamController::class)->update($request, $p);
        $this->disk->assertExists($this->old);
        $this->disk->assertMissing($current);
        $this->disk->assertExists($p->fresh()->hinh_anh);
    }

    public function test_unauthorized_and_invalid_uploads_have_no_side_effects(): void
    {
        $p = $this->product();
        $this->put('/admin/san-pham/'.$p->id, $this->data + ['hinh_anh' => UploadedFile::fake()->create('x.txt', 1, 'text/plain')])->assertSessionHasErrors('hinh_anh');
        $this->actingAs(User::factory()->create());
        $this->post('/admin/san-pham', $this->data + ['hinh_anh' => $this->png()])->assertForbidden();
        $this->put('/admin/san-pham/'.$p->id, $this->data + ['hinh_anh' => $this->png()])->assertForbidden();
        $this->delete('/admin/san-pham/'.$p->id)->assertForbidden();
        $this->assertSame([$this->old], $this->disk->allFiles());
        $this->assertSame($this->old, SanPham::sole()->hinh_anh);
    }

    public function test_failed_storage_does_not_create_or_replace(): void
    {
        $p = $this->product();
        $disk = \Mockery::mock($this->disk);
        $disk->shouldReceive('putFileAs')->twice()->andReturn(false);
        Storage::set('public', $disk);
        $this->post('/admin/san-pham', ['ma_san_pham' => 'NEW', 'hinh_anh' => $this->png()] + $this->data)->assertSessionHasErrors('hinh_anh');
        $this->put('/admin/san-pham/'.$p->id, $this->data + ['hinh_anh' => $this->png()])->assertSessionHasErrors('hinh_anh');
        $this->assertSame($this->old, SanPham::sole()->hinh_anh);
        $this->disk->assertExists($this->old);
    }

    public function test_failed_cleanup_keeps_committed_upload(): void
    {
        $p = $this->product();
        $disk = \Mockery::mock($this->disk);
        $disk->shouldReceive('delete')->once()->with($this->old)->andThrow(new \RuntimeException('fixture'));
        Storage::set('public', $disk);
        $this->put('/admin/san-pham/'.$p->id, $this->data + ['hinh_anh' => $this->png()])->assertSessionHas('success');
        $this->assertNotSame($this->old, $p->fresh()->hinh_anh);
        $this->disk->assertExists([$this->old, $p->fresh()->hinh_anh]);
    }
}
