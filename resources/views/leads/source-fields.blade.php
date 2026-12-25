<x-ui.field name="title" id="so_t" label="ชื่อแหล่งข้อมูล" req max="200" :value="$s?->title" ph="เช่น หน้าเกี่ยวกับเรา" />
<x-ui.field name="kind" id="so_k" label="ชนิด" type="select" :opts="collect(\App\Models\Source::KINDS)->map(fn ($k) => $k[0])->all()" :value="$s?->kind ?? 'doc'" />
<x-ui.field name="url" id="so_u" label="ลิงก์" en max="500" :value="$s?->url" ph="https://" />
<x-ui.field name="seen_on" id="so_d" label="วันที่เปิดดู" type="date" req :value="$s?->seen_on ?? today()->toDateString()" :max="today()->toDateString()" />
<x-ui.field name="body" id="so_b" label="ข้อความที่ใช้อ้างอิง" type="textarea" :rows="$s ? 16 : 5" max="20000" :value="$s?->body" hint="เก็บเฉพาะส่วนที่ใช้จริง ไม่เก็บข้อมูลส่วนตัวของคนที่ไม่เกี่ยว" />
