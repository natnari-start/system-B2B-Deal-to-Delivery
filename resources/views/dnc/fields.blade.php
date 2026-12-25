<x-ui.field name="reason" id="dn_r" label="เหตุผล" type="select" :opts="\App\Models\DncEvent::REASONS" req="เลือกเหตุผล" ph="เลือก" wide />
<x-ui.field name="note" id="dn_n" label="รายละเอียด" type="textarea" rows="2" max="500" ph="เช่น คุณเอบอกทางโทรศัพท์ว่าไม่ให้โทรอีก" />
