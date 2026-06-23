-- ============================================
-- Order Management System (OMS) Database Schema
-- 仓储和配送服务 - 订单管理系统
-- ============================================

CREATE DATABASE IF NOT EXISTS `oms_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `oms_db`;

-- --------------------------------------------
-- 1. Users table (系统用户)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_user`;
CREATE TABLE `oms_user` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username`      VARCHAR(50)  NOT NULL UNIQUE COMMENT '登录账号',
    `password`      VARCHAR(255) NOT NULL COMMENT '登录密码',
    `real_name`     VARCHAR(50)  NOT NULL COMMENT '真实姓名',
    `role`          ENUM('admin','data_admin','cs','reviewer') NOT NULL COMMENT '角色: 系统管理员/基础数据管理员/客服/审核员',
    `phone`         VARCHAR(20)  DEFAULT NULL COMMENT '联系电话',
    `email`         VARCHAR(100) DEFAULT NULL COMMENT '电子邮箱',
    `status`        TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '状态 1启用 0禁用',
    `create_time`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB COMMENT='系统用户表';

-- --------------------------------------------
-- 2. Customer table (客户基本信息)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_customer`;
CREATE TABLE `oms_customer` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name_cn`       VARCHAR(100) NOT NULL COMMENT '客户中文名称',
    `name_en`       VARCHAR(100) DEFAULT NULL COMMENT '客户英文名称',
    `short_name`    VARCHAR(50)  DEFAULT NULL COMMENT '客户简称',
    `province`      VARCHAR(30)  DEFAULT NULL COMMENT '省',
    `city`          VARCHAR(30)  DEFAULT NULL COMMENT '市',
    `district`      VARCHAR(30)  DEFAULT NULL COMMENT '区',
    `manager`       VARCHAR(50)  DEFAULT NULL COMMENT '负责人',
    `manager_phone` VARCHAR(20)  DEFAULT NULL COMMENT '负责人联系电话',
    `address`       VARCHAR(255) DEFAULT NULL COMMENT '客户地址',
    `email`         VARCHAR(100) DEFAULT NULL COMMENT '电子邮箱',
    `zip_code`      VARCHAR(10)  DEFAULT NULL COMMENT '邮政编码',
    `bank_name`     VARCHAR(100) DEFAULT NULL COMMENT '开户银行',
    `bank_account`  VARCHAR(50)  DEFAULT NULL COMMENT '银行账号',
    `status`        TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '状态 1正常 0停用',
    `create_time`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB COMMENT='客户基本信息表';

-- --------------------------------------------
-- 3. Customer Contact table (客户联系人)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_customer_contact`;
CREATE TABLE `oms_customer_contact` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `customer_id`   INT UNSIGNED NOT NULL COMMENT '所属客户ID',
    `name`          VARCHAR(50)  NOT NULL COMMENT '联系人姓名',
    `title`         VARCHAR(30)  DEFAULT NULL COMMENT '联系人称谓',
    `mobile`        VARCHAR(20)  DEFAULT NULL COMMENT '联系人手机',
    `phone`         VARCHAR(20)  DEFAULT NULL COMMENT '联系人电话',
    `fax`           VARCHAR(20)  DEFAULT NULL COMMENT '联系人传真',
    `email`         VARCHAR(100) DEFAULT NULL COMMENT '电子邮箱',
    `create_time`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `oms_customer`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB COMMENT='客户联系人表';

-- --------------------------------------------
-- 4. Goods table (货物基本信息)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_goods`;
CREATE TABLE `oms_goods` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name`          VARCHAR(100) NOT NULL COMMENT '货物名称',
    `category`      VARCHAR(50)  DEFAULT NULL COMMENT '货物所属类型',
    `packaging`     VARCHAR(30)  DEFAULT NULL COMMENT '包装方式',
    `unit`          VARCHAR(20)  DEFAULT NULL COMMENT '计量单位',
    `length`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位长度(cm)',
    `width`         DECIMAL(10,2) DEFAULT NULL COMMENT '单位宽度(cm)',
    `height`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位高度(cm)',
    `weight`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位重量(kg)',
    `temp`          DECIMAL(5,1)  DEFAULT NULL COMMENT '保鲜温度(℃)',
    `shelf_life`    INT           DEFAULT NULL COMMENT '保质期(天)',
    `unit_price`    DECIMAL(10,2) DEFAULT NULL COMMENT '单价(元)',
    `status`        TINYINT(1)    NOT NULL DEFAULT 1 COMMENT '状态 1正常 0停用',
    `create_time`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB COMMENT='货物基本信息表';

-- --------------------------------------------
-- 5. Order table (订单信息)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_order`;
CREATE TABLE `oms_order` (
    `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_no`          VARCHAR(30)  NOT NULL UNIQUE COMMENT '订单编号',
    `customer_id`       INT UNSIGNED NOT NULL COMMENT '客户ID',
    `order_date`        DATE         NOT NULL COMMENT '下订单日期',
    -- Sender info (发货人)
    `sender_name`       VARCHAR(50)  DEFAULT NULL COMMENT '发货人',
    `sender_phone`      VARCHAR(20)  DEFAULT NULL COMMENT '发货人联系电话',
    `sender_address`    VARCHAR(255) DEFAULT NULL COMMENT '发货地址',
    `sender_region`     VARCHAR(100) DEFAULT NULL COMMENT '发货地省市区',
    `sender_email`      VARCHAR(100) DEFAULT NULL COMMENT '发货人电子邮箱',
    -- Receiver info (收货人)
    `receiver_name`     VARCHAR(50)  DEFAULT NULL COMMENT '收货人',
    `receiver_phone`    VARCHAR(20)  DEFAULT NULL COMMENT '收货人联系电话',
    `receiver_address`  VARCHAR(255) DEFAULT NULL COMMENT '收货地址',
    `receiver_region`   VARCHAR(100) DEFAULT NULL COMMENT '收货地省市区',
    `receiver_email`    VARCHAR(100) DEFAULT NULL COMMENT '收货人电子邮箱',
    -- Status & audit (状态与审核)
    `status`            ENUM('draft','submitted','approved','rejected') NOT NULL DEFAULT 'draft' COMMENT '订单状态',
    `reviewer_id`       INT UNSIGNED DEFAULT NULL COMMENT '审核人ID',
    `review_comment`    TEXT         DEFAULT NULL COMMENT '审核意见',
    `review_time`       DATETIME     DEFAULT NULL COMMENT '审核时间',
    -- Meta
    `created_by`        INT UNSIGNED NOT NULL COMMENT '创建人ID',
    `create_time`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `update_time`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`customer_id`) REFERENCES `oms_customer`(`id`),
    FOREIGN KEY (`reviewer_id`) REFERENCES `oms_user`(`id`),
    FOREIGN KEY (`created_by`)  REFERENCES `oms_user`(`id`)
) ENGINE=InnoDB COMMENT='订单信息表';

-- --------------------------------------------
-- 6. Order Detail table (订单货物详情)
-- --------------------------------------------
DROP TABLE IF EXISTS `oms_order_detail`;
CREATE TABLE `oms_order_detail` (
    `id`            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id`      INT UNSIGNED NOT NULL COMMENT '订单ID',
    `goods_id`      INT UNSIGNED NOT NULL COMMENT '货物ID',
    `goods_name`    VARCHAR(100) NOT NULL COMMENT '货物名称(快照)',
    `category`      VARCHAR(50)  DEFAULT NULL COMMENT '货物类型(快照)',
    `packaging`     VARCHAR(30)  DEFAULT NULL COMMENT '包装方式(快照)',
    `unit`          VARCHAR(20)  DEFAULT NULL COMMENT '计量单位(快照)',
    `length`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位长度(快照)',
    `width`         DECIMAL(10,2) DEFAULT NULL COMMENT '单位宽度(快照)',
    `height`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位高度(快照)',
    `weight`        DECIMAL(10,2) DEFAULT NULL COMMENT '单位重量(快照)',
    `temp`          DECIMAL(5,1)  DEFAULT NULL COMMENT '保鲜温度(快照)',
    `shelf_life`    INT           DEFAULT NULL COMMENT '保质期(快照)',
    `quantity`      INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '数量',
    `unit_price`    DECIMAL(10,2) DEFAULT NULL COMMENT '单价(快照)',
    `total_price`   DECIMAL(12,2) DEFAULT NULL COMMENT '小计金额(快照)',
    `remark`        VARCHAR(255) DEFAULT NULL COMMENT '备注',
    FOREIGN KEY (`order_id`) REFERENCES `oms_order`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`goods_id`) REFERENCES `oms_goods`(`id`)
) ENGINE=InnoDB COMMENT='订单货物详情表';

-- ============================================
-- Database Views (数据库视图)
-- ============================================

-- View 1: Pending review orders with customer info (待审核订单视图)
CREATE OR REPLACE VIEW `v_order_pending_review` AS
SELECT
    o.id,
    o.order_no,
    o.order_date,
    c.name_cn   AS customer_name,
    c.short_name AS customer_short,
    o.sender_name,
    o.sender_phone,
    o.receiver_name,
    o.receiver_phone,
    o.receiver_address,
    o.receiver_region,
    o.status,
    u.real_name AS created_by_name,
    o.create_time
FROM oms_order o
JOIN oms_customer c ON o.customer_id = c.id
JOIN oms_user u     ON o.created_by = u.id
WHERE o.status = 'submitted'
ORDER BY o.create_time ASC;

-- View 2: Customer order summary (客户订单汇总视图)
CREATE OR REPLACE VIEW `v_customer_order_summary` AS
SELECT
    c.id          AS customer_id,
    c.name_cn     AS customer_name,
    c.short_name  AS customer_short,
    COUNT(o.id)   AS total_orders,
    SUM(CASE WHEN o.status = 'draft'     THEN 1 ELSE 0 END) AS draft_count,
    SUM(CASE WHEN o.status = 'submitted' THEN 1 ELSE 0 END) AS submitted_count,
    SUM(CASE WHEN o.status = 'approved'  THEN 1 ELSE 0 END) AS approved_count,
    SUM(CASE WHEN o.status = 'rejected'  THEN 1 ELSE 0 END) AS rejected_count
FROM oms_customer c
LEFT JOIN oms_order o ON c.id = o.customer_id
WHERE c.status = 1
GROUP BY c.id, c.name_cn, c.short_name
ORDER BY total_orders DESC;

-- View 3: Order detail overview (订单明细概览视图)
CREATE OR REPLACE VIEW `v_order_detail_overview` AS
SELECT
    od.id,
    o.order_no,
    o.order_date,
    o.status       AS order_status,
    c.name_cn      AS customer_name,
    od.goods_name,
    od.category,
    od.packaging,
    od.unit,
    od.quantity,
    od.unit_price,
    od.total_price,
    od.length,
    od.width,
    od.height,
    od.weight,
    od.temp,
    od.shelf_life,
    od.remark
FROM oms_order_detail od
JOIN oms_order o    ON od.order_id = o.id
JOIN oms_customer c ON o.customer_id = c.id
ORDER BY o.order_date DESC;

-- ============================================
-- Initial Data (初始数据)
-- ============================================

-- Default admin user (password: admin123)
INSERT INTO `oms_user` (`username`, `password`, `real_name`, `role`, `phone`, `email`) VALUES
('admin',      '$2y$10$qwSezldRb.CKqnoG4wsaaeR.koVu3MHIlvUC./dfmol9dEFqUGol2', '系统管理员', 'admin',      '13800000001', 'admin@oms.com'),
('data_admin', '$2y$10$qwSezldRb.CKqnoG4wsaaeR.koVu3MHIlvUC./dfmol9dEFqUGol2', '基础数据员', 'data_admin', '13800000002', 'data@oms.com'),
('cs01',       '$2y$10$qwSezldRb.CKqnoG4wsaaeR.koVu3MHIlvUC./dfmol9dEFqUGol2', '客服小王',   'cs',          '13800000003', 'cs01@oms.com'),
('reviewer01', '$2y$10$qwSezldRb.CKqnoG4wsaaeR.koVu3MHIlvUC./dfmol9dEFqUGol2', '审核员李',   'reviewer',    '13800000004', 'reviewer@oms.com');

-- Sample customers
INSERT INTO `oms_customer` (`name_cn`, `name_en`, `short_name`, `province`, `city`, `district`, `manager`, `manager_phone`, `address`, `email`, `zip_code`, `bank_name`, `bank_account`) VALUES
('大连海昌物流有限公司', 'Dalian Haichang Logistics Co.,Ltd', '海昌物流', '辽宁省', '大连市', '甘井子区', '张伟', '13904110001', '大连市甘井子区华北路100号', 'zhangwei@haichang.com', '116000', '中国工商银行大连分行', '6222023400001234567'),
('沈阳盛达贸易有限公司', 'Shenyang Shengda Trading Co.,Ltd', '盛达贸易', '辽宁省', '沈阳市', '铁西区', '李明', '13902420002', '沈阳市铁西区建设大路200号', 'liming@shengda.com', '110000', '中国建设银行沈阳分行', '6227002900007654321'),
('上海远洋国际货运有限公司', 'Shanghai Ocean International Freight Co.,Ltd', '远洋货运', '上海市', '上海市', '浦东新区', '王芳', '13902130003', '上海市浦东新区外高桥保税区3号', 'wangfang@ocean-freight.com', '200120', '中国银行上海分行', '6217001200009876543');

-- Sample contacts
INSERT INTO `oms_customer_contact` (`customer_id`, `name`, `title`, `mobile`, `phone`, `fax`, `email`) VALUES
(1, '张伟', '总经理', '13904110001', '0411-87654321', '0411-87654320', 'zhangwei@haichang.com'),
(1, '赵丽', '业务经理', '13904110002', '0411-87654322', NULL, 'zhaoli@haichang.com'),
(2, '李明', '总经理', '13902420002', '024-88765432', '024-88765430', 'liming@shengda.com'),
(3, '王芳', '运营总监', '13902130003', '021-50987654', '021-50987650', 'wangfang@ocean-freight.com'),
(3, '陈强', '物流经理', '13902130004', '021-50987655', NULL, 'chenqiang@ocean-freight.com');

-- Sample goods
INSERT INTO `oms_goods` (`name`, `category`, `packaging`, `unit`, `length`, `width`, `height`, `weight`, `temp`, `shelf_life`, `unit_price`) VALUES
('冷冻三文鱼', '冷冻食品', '泡沫箱', '箱', 60.00, 40.00, 30.00, 25.00, -18.0, 180, 850.00),
('精密电子元件', '电子产品', '防静电箱', '箱', 50.00, 35.00, 25.00, 8.00, 22.0, 365, 12000.00),
('品牌运动鞋', '服装鞋帽', '纸箱', '箱', 70.00, 50.00, 40.00, 15.00, NULL, NULL, 3200.00),
('医用口罩', '医疗器械', '纸箱', '箱', 45.00, 35.00, 30.00, 5.00, NULL, 730, 1800.00),
('有机蔬菜', '生鲜食品', '保温箱', '箱', 55.00, 40.00, 35.00, 20.00, 4.0, 7, 420.00);

-- Sample order
INSERT INTO `oms_order` (`order_no`, `customer_id`, `order_date`, `sender_name`, `sender_phone`, `sender_address`, `sender_region`, `sender_email`, `receiver_name`, `receiver_phone`, `receiver_address`, `receiver_region`, `receiver_email`, `status`, `created_by`) VALUES
('OMS202605290001', 1, '2026-05-29', '张伟', '13904110001', '大连市甘井子区华北路100号', '辽宁省大连市甘井子区', 'zhangwei@haichang.com', '刘强', '13801010005', '北京市朝阳区建国路88号', '北京市朝阳区', 'liuqiang@example.com', 'draft', 3),
('OMS202605290002', 2, '2026-05-29', '李明', '13902420002', '沈阳市铁西区建设大路200号', '辽宁省沈阳市铁西区', 'liming@shengda.com', '孙丽', '13802020006', '广州市天河区体育西路120号', '广东省广州市天河区', 'sunli@example.com', 'submitted', 3);

-- Sample order details
INSERT INTO `oms_order_detail` (`order_id`, `goods_id`, `goods_name`, `category`, `packaging`, `unit`, `length`, `width`, `height`, `weight`, `temp`, `shelf_life`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, '冷冻三文鱼', '冷冻食品', '泡沫箱', '箱', 60.00, 40.00, 30.00, 25.00, -18.0, 180, 10, 850.00, 8500.00),
(1, 3, '品牌运动鞋', '服装鞋帽', '纸箱', '箱', 70.00, 50.00, 40.00, 15.00, NULL, NULL, 5, 3200.00, 16000.00),
(2, 2, '精密电子元件', '电子产品', '防静电箱', '箱', 50.00, 35.00, 25.00, 8.00, 22.0, 365, 20, 12000.00, 240000.00),
(2, 4, '医用口罩', '医疗器械', '纸箱', '箱', 45.00, 35.00, 30.00, 5.00, NULL, 730, 50, 1800.00, 90000.00);
