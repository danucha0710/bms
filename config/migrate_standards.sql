-- Idempotent migration script for BPCC BMS (MariaDB 10.4+)
-- Safe to run on existing databases without losing data.

ALTER TABLE `system`
  ADD COLUMN IF NOT EXISTS `st_guarantor_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT '0=ปิด, 1=เปิด การอนุมัติผู้ค้ำ',
  ADD COLUMN IF NOT EXISTS `st_logo` varchar(255) DEFAULT NULL COMMENT 'โลโก้',
  ADD COLUMN IF NOT EXISTS `st_org_name` varchar(255) DEFAULT NULL COMMENT 'ชื่อหน่วยงาน',
  ADD COLUMN IF NOT EXISTS `st_president_name` varchar(255) DEFAULT NULL COMMENT 'ชื่อประธาน',
  ADD COLUMN IF NOT EXISTS `st_finance_name` varchar(255) DEFAULT NULL COMMENT 'ชื่อเจ้าหน้าที่การเงิน';

ALTER TABLE `member`
  MODIFY COLUMN `mem_amount_stock` int(10) UNSIGNED NOT NULL DEFAULT 0 COMMENT 'จำนวนเงินหุ้น',
  MODIFY COLUMN `mem_common_credit` int(10) UNSIGNED NOT NULL DEFAULT 0,
  MODIFY COLUMN `mem_emergency_credit` int(10) UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE `borrowing`
  MODIFY COLUMN `bw_round` varchar(15) NOT NULL,
  MODIFY COLUMN `bw_status` tinyint(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=ยังไม่จ่าย, 1=จ่ายแล้ว, 2=ยกเลิก(รีเซ็ต)';

ALTER TABLE `borrow_alert`
  MODIFY COLUMN `ba_read_status` tinyint(1) UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE `borrow_request`
  MODIFY COLUMN `br_respond` text DEFAULT NULL COMMENT 'ข้อความตอบกลับจากเจ้าหน้าที่',
  MODIFY COLUMN `br_status` tinyint(1) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=รอพิจารณา, 1=อนุมัติ, 2=ไม่อนุมัติ',
  MODIFY COLUMN `br_approve_by` varchar(13) NOT NULL DEFAULT '',
  MODIFY COLUMN `br_interest_rate` float UNSIGNED NOT NULL DEFAULT 0 COMMENT 'อัตราดอกเบี้ย',
  MODIFY COLUMN `br_date_approve` datetime DEFAULT NULL;

ALTER TABLE `borrowing`
  ADD INDEX IF NOT EXISTS `idx_borrowing_br_id` (`br_id`),
  ADD INDEX IF NOT EXISTS `idx_borrowing_mem_status_date` (`mem_id`, `bw_status`, `bw_date_pay`);

ALTER TABLE `borrow_alert`
  ADD INDEX IF NOT EXISTS `idx_ba_mem_read` (`mem_id`, `ba_read_status`);

ALTER TABLE `borrow_log`
  ADD INDEX IF NOT EXISTS `idx_bl_mem_date` (`mem_id`, `bl_date`);

ALTER TABLE `borrow_request`
  ADD INDEX IF NOT EXISTS `idx_br_mem_status` (`mem_id`, `br_status`),
  ADD INDEX IF NOT EXISTS `idx_br_status_date` (`br_status`, `br_date_request`),
  ADD INDEX IF NOT EXISTS `idx_br_g1` (`guarantor_1_id`),
  ADD INDEX IF NOT EXISTS `idx_br_g2` (`guarantor_2_id`);
