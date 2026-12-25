<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Invitation;
use App\Models\Lead;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Tag;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Workspace;
use Database\Seeders\DemoSeeder;
use Database\Seeders\HistorySeeder;
use Database\Seeders\SalesSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * ลบข้อมูลตัวอย่างที่มากับตัวติดตั้ง จับจากชื่อบริษัทและอีเมลที่ระบบใส่เองเท่านั้น
 * ของที่ผู้ใช้เพิ่มหรือเปลี่ยนชื่อแล้วไม่ถูกแตะ
 */
class DemoData
{
    private const ABOUT = 'ทีมขายกรุงเทพและปริมณฑล';

    public static function companies(): array
    {
        return [...array_column(SalesSeeder::LEADS, 0), ...array_column(SalesSeeder::NORTH, 0), ...array_keys(HistorySeeder::LEADS), HistorySeeder::WEB];
    }

    private static function leads(): Builder
    {
        return Lead::withTrashed()->whereIn('company', self::companies());
    }

    private static function users(): Builder
    {
        return User::whereIn('email', [...DemoSeeder::emails(), 'owner@example.com'])->when(auth()->id(), fn ($q, $id) => $q->whereKeyNot($id));
    }

    private static function vendors(): Builder
    {
        return Vendor::whereIn('name', array_keys(SalesSeeder::VENDORS));
    }

    /** @return array{leads: int, deals: int, calls: int, products: int, users: int} */
    public static function count(): array
    {
        $ids = self::leads()->select('id');

        return ['leads' => self::leads()->count(), 'deals' => DB::table('deals')->whereIn('lead_id', $ids)->count(), 'calls' => DB::table('calls')->whereIn('lead_id', $ids)->count(),
            'products' => Product::withTrashed()->whereIn('vendor_id', self::vendors()->select('id'))->count(), 'users' => self::users()->where('is_active', true)->count()];
    }

    public static function exists(): bool
    {
        return self::leads()->exists() || self::vendors()->exists() || self::users()->where('is_active', true)->exists();
    }

    /** @return array{kept: int} สินค้าตัวอย่างที่ลีดจริงใช้อยู่ ต้องเก็บไว้ */
    public function remove(): array
    {
        $files = [];
        $photos = [];
        $kept = DB::transaction(function () use (&$files, &$photos) {
            $ids = self::leads()->pluck('id')->all();
            $files = [...DB::table('sources')->whereIn('lead_id', $ids)->whereNotNull('file_path')->pluck('file_path'), ...DB::table('email_items')->join('emails', 'emails.id', '=', 'email_id')->whereIn('lead_id', $ids)->whereNotNull('email_items.file_path')->pluck('email_items.file_path')];
            foreach ($ids as $id) {
                DB::table('notices')->where('url', 'like', '%/leads/'.$id)->orWhere('url', 'like', '%/leads/'.$id.'/%')->delete();
            }
            DB::table('dnc_events')->whereIn('lead_id', $ids)->delete(); // รหัสที่ห้ามถูกลบตาม
            DB::table('leads')->whereIn('id', $ids)->delete(); // สาย อีเมล หลักฐาน และดีลหายตาม

            $kept = 0;
            foreach (self::vendors()->get() as $v) {
                foreach (Product::withTrashed()->where('vendor_id', $v->id)->with('photos')->get() as $p) {
                    $used = collect(['lead_product', 'deal_product', 'call_product', 'web_inquiries'])->contains(fn ($t) => DB::table($t)->where('product_id', $p->id)->exists());
                    // สินค้าที่ผู้ใช้เพิ่มเองใต้บริษัทตัวอย่างก็เก็บไว้
                    if ($used || ! in_array($p->name, array_column(SalesSeeder::VENDORS[$v->name][1], 0), true)) {
                        $kept++;

                        continue;
                    }
                    $photos = [...$photos, ...$p->photos->flatMap(fn ($x) => [$x->path, $x->thumb])->filter()->all()];
                    DB::table('products')->where('id', $p->id)->delete();
                }
                if (! Product::withTrashed()->where('vendor_id', $v->id)->exists()) {
                    $v->delete();
                }
            }
            ProductCategory::whereIn('name', collect(SalesSeeder::VENDORS)->flatMap(fn ($v) => array_column($v[1], 1))->unique())->whereNotExists(fn ($q) => $q->from('products')->selectRaw('1')->whereColumn('product_category_id', 'product_categories.id'))->delete();
            Tag::whereIn('name', collect([...SalesSeeder::LEADS, ...SalesSeeder::NORTH])->flatMap(fn ($l) => $l[5])->unique())->whereNotExists(fn ($q) => $q->from('lead_tag')->selectRaw('1')->whereColumn('tag_id', 'tags.id'))->delete();
            Invitation::where('email', 'new-sales@example.com')->delete();

            foreach (self::users()->get() as $u) {
                // เผื่อผู้ใช้มอบงานจริงให้บัญชีตัวอย่างไปแล้ว ปิดบัญชีไว้แต่ไม่ลบ
                $busy = Lead::withTrashed()->where('owner_id', $u->id)->exists() || Activity::where('assignee_id', $u->id)->exists() || DB::table('calls')->where('user_id', $u->id)->exists();
                if ($u->isLastOwner()) {
                    continue;
                }
                $busy ? $u->update(['is_active' => false]) : $u->delete();
            }
            $n = Workspace::where('code', 'NORTH')->where('name', 'ทีมขายภาคเหนือ')->first();
            if ($n && Workspace::where('is_active', true)->whereKeyNot($n->id)->exists() && ! $n->users()->exists() && ! collect(['leads', 'products', 'vendors', 'invitations', 'dnc_events'])->contains(fn ($t) => DB::table($t)->where('workspace_id', $n->id)->exists())) {
                $n->delete();
            }
            Workspace::where('about', self::ABOUT)->update(['about' => null]);

            return $kept;
        });
        Storage::disk('local')->delete($files);
        Storage::disk('public')->delete($photos);

        return ['kept' => $kept];
    }
}
