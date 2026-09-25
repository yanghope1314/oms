# OMS — Warehouse & Distribution Order Management System

> **Database Principles** course project
> Academic year 2025–2026, second semester
> Dalian Maritime University · School of Shipping Economics and Management · Big Data Management and Application

*[中文说明见下方 ↓](#中文说明)*

---

## Background

A transport company providing warehousing and distribution services needs an **Order Management System (OMS)** to maintain customer and goods master data and to handle the order lifecycle.

The system supports four collaborating roles — **System Administrator**, **Master Data Administrator**, **Customer Service**, and **Reviewer** — covering the full flow from customer/goods master data maintenance → order entry → submission for review → approval or rejection.

---

## Environment

| Component | Version / Configuration |
|-----------|-------------------------|
| OS | Windows 11 |
| Web server | Apache 2.4 (WampServer bundle) |
| Database | MySQL 8.0+ |
| Language | PHP 8.0+ |
| Framework | ThinkPHP 8.0 (MVC) |
| Front end | Bootstrap 5.3 |
| Package manager | Composer |

---

## Functional Modules

### 1. Authentication & Role-Based Access Control (RBAC)
- Four roles: `admin`, `data_admin`, `cs` (customer service), `reviewer`
- Session-based login; passwords stored as bcrypt hashes
- Method-level permission checks in the controller layer (`requireRole()`); each role sees a different menu and feature set

### 2. Customer Management
- CRUD for customer master data (Chinese name, English name, short name, province/city/district, address, account manager, bank details)
- Supports **multiple business contacts** per customer (dynamic form, add/remove rows)
- Fuzzy search by Chinese name / English name / short name
- Customer detail page lists the associated orders

### 3. Goods Management
- CRUD for goods master data (name, category, packaging, specifications, storage conditions)
- Specifications: length × width × height (cm), weight (kg)
- Storage conditions: preservation temperature (°C), shelf life (days)
- **Unit price** (CNY), auto-filled into orders when the goods item is selected
- Fuzzy search by name / category

### 4. Order Management (core module)
- **Order workflow**: draft → submitted for review → approved / rejected
- Customer service creates an order: selecting a customer **auto-fills** consignor details via JavaScript; selecting goods shows a **specification preview**
- Each order line auto-fills the **unit price** (read from goods master data) and **computes the line subtotal in real time** (quantity × unit price)
- Dynamically add / remove order lines; each line shows its own unit price and subtotal
- Editing: only drafts are editable, and customer service can edit only their own orders
- Submission: a draft becomes pending-review on submission and can no longer be edited by customer service
- Terminal-state protection: approved/rejected orders cannot be modified by anyone

### 5. Order Review
- Reviewers can view the full details of pending orders
- Shipping/consignee details may be corrected during review (to reflect prior discussion with the customer)
- Reviewers record a comment and choose **Approve** or **Reject**
- Reviewer identity, timestamp and comment are stored on completion

### 6. User Management (System Administrator only)
- CRUD for system users and role assignment
- Leaving the password field blank on edit keeps the existing password
- Enable / disable accounts
- The currently logged-in user cannot delete themselves

---

## Database Design

### E-R Model

Six core tables covering the following entities and relationships:

```
Customer ──1:N──→ CustomerContact
Customer ──1:N──→ Order
Order    ──1:N──→ OrderDetail
Goods    ──1:N──→ OrderDetail
User     ──1:N──→ Order.created_by
User     ──1:N──→ Order.reviewer_id
```

### Tables

| Table | Purpose | Key columns |
|-------|---------|-------------|
| `oms_user` | System users | username, password (bcrypt), role (ENUM), status |
| `oms_customer` | Customer master data | name_cn, name_en, short_name, province/city/district, account manager, bank details |
| `oms_customer_contact` | Customer contacts | customer_id (FK), name, title, mobile, phone, fax, email |
| `oms_goods` | Goods master data | name, category, packaging, dimensions, weight, preservation temperature, shelf life, **unit_price** |
| `oms_order` | Orders | order_no (UNIQUE), customer_id (FK), shipping/consignee details, status (ENUM), review fields |
| `oms_order_detail` | Order lines | order_id (FK), goods_id (FK), goods snapshot fields, quantity, **unit_price**, **total_price** |

> **Design highlight**: the order-detail table stores a **snapshot** of the goods information (name, category, packaging, dimensions, weight…) rather than only a `goods_id` reference. This keeps historical orders unaffected by later edits to goods master data, preserving historical consistency.

### Views (3)

| View | Purpose |
|------|---------|
| `v_order_pending_review` | Pending-review orders (with customer name and creator) |
| `v_customer_order_summary` | Per-customer order totals by status |
| `v_order_detail_overview` | Order × customer × goods join overview |

### Order Status Workflow

```
draft ──→ submitted ──→ approved
                    └─→ rejected
```

---

## Quick Start

### 1. Requirements
- PHP 8.0+
- MySQL 8.0+
- Apache (WampServer recommended)
- Composer

### 2. Installation

```bash
# Clone
git clone https://github.com/yanghope1314/oms.git
cd oms

# Install dependencies (if vendor/ is empty)
composer install

# Configure environment
cp .env.example .env
# Edit .env with your database connection details

# Import the database
mysql -u root -p < database.sql
# or import database.sql through phpMyAdmin
```

### 3. Apache Configuration

Point Apache's `DocumentRoot` at the project's `public/` directory, or configure a virtual host:

```
<VirtualHost *:80>
    DocumentRoot "C:/wamp64/www/oms/public"
    ServerName oms.local
</VirtualHost>
```

Make sure `mod_rewrite` is enabled.

### 4. Access

```
http://localhost/oms/public/
```

### 5. Test Accounts

| Role | Username | Password |
|------|----------|----------|
| System Administrator | admin | admin123 |
| Master Data Administrator | data_admin | admin123 |
| Customer Service | cs01 | admin123 |
| Reviewer | reviewer01 | admin123 |

---

## Repository Layout

```
oms/
├── app/                        # application core
│   ├── controller/             # controllers
│   │   ├── Login.php           # authentication
│   │   ├── Index.php           # dashboard
│   │   ├── Customer.php        # customer CRUD + contacts
│   │   ├── Goods.php           # goods CRUD
│   │   ├── Order.php           # order CRUD + review workflow
│   │   └── User.php            # user management (admin only)
│   ├── model/                  # data models
│   │   ├── Customer.php        # (relates to Contact, Order)
│   │   ├── CustomerContact.php
│   │   ├── Goods.php
│   │   ├── Order.php           # includes auto-generated order numbers
│   │   ├── OrderDetail.php
│   │   └── User.php            # password hashing / verification
│   ├── BaseController.php      # base class (auth / authorisation / response helpers)
│   └── common.php              # shared helpers
├── config/                     # configuration
│   ├── app.php                 # application config
│   ├── database.php            # database connection
│   ├── view.php                # view engine
│   ├── route.php               # routes
│   ├── session.php             # sessions
│   └── log.php                 # logging
├── public/                     # web entry point
│   ├── index.php
│   ├── .htaccess               # URL rewriting
│   └── css/style.css
├── route/app.php               # route definitions (30+ rules)
├── view/                       # view templates (17 files)
│   ├── layout/                 # shared layout (sidebar, topbar, footer)
│   ├── login/
│   ├── index/                  # dashboard
│   ├── customer/
│   ├── goods/
│   ├── order/                  # list / add / edit / detail / review
│   └── user/
├── database.sql                # full schema + seed data
├── composer.json
├── .env.example
└── .gitignore
```

---

## Key Implementation Notes

### Database access (PDO / ORM)
Connection parameters live in ThinkPHP's `config/database.php`; the framework uses the PDO extension underneath. Models extend `think\Model`, giving full ORM capability (relations, pagination, automatic timestamps).

### RBAC
`BaseController` defines `requireRole()`, which each controller method calls before executing. Role information is held in the session and re-validated on every request.

### Order state machine
- Customer service creates → `draft`
- Customer service submits → `submitted` (no longer editable by them)
- Reviewer acts → `approved` / `rejected` (order details may be corrected during review)
- Terminal states `approved` / `rejected` are immutable

### Front-end interaction
- Selecting a customer auto-fills shipping details (JavaScript)
- Selecting goods shows a specification preview and **auto-fills the unit price**
- Contacts and order lines can be added/removed dynamically with **live order-total calculation**

---

## Design Decisions

1. **Order-line snapshot** — order lines store a full snapshot of goods information, so historical orders survive later changes to master data (trading space for time, redundancy for stability)
2. **Contacts modelled separately** — contact data is split out of the customer table and linked 1:N by foreign key
3. **Role enumeration** — `user.role` uses a MySQL ENUM to define the four roles explicitly
4. **Password security** — stored via `password_hash(PASSWORD_BCRYPT)`
5. **Cascading deletion** — deleting an order removes its lines (`ON DELETE CASCADE`)
6. **Pricing** — unit price is maintained on goods master data; order lines auto-fill it and compute subtotals in real time (front-end JS plus back-end verification)

---

## Course Information

- **Course**: Database Principles
- **Project title**: Warehousing and Distribution Services — Order Management System (OMS)
- **School**: School of Shipping Economics and Management
- **Major**: Big Data Management and Application
- **Instructor**: Chaohui Li
- **Completed**: June 2026

---

## References

1. Wang Shan. *Introduction to Database Systems* (6th ed.). Higher Education Press.
2. ThinkPHP 8.0 official documentation
3. MySQL 8.0 Reference Manual
4. Bootstrap 5.3 Documentation

---

## License

Apache-2.0

---
---

# 中文说明

**仓储配送订单管理系统**

> **数据库原理** 课程设计项目
> 2025~2026学年第二学期
> 大连海事大学 · 航运经济与管理学院 · 大数据管理与应用

---

## 项目背景

运输企业为客户提供仓储和配送服务，需要开发一套**订单管理系统（Order Management System, OMS）**，对客户基本信息、货物基本信息进行管理和维护，并提供订单服务功能。

系统支持四种角色的用户协同工作：**系统管理员**、**基础数据管理员**、**客服**、**审核员**，覆盖从客户/货物基础数据维护 → 订单录入 → 提交审核 → 审核通过/不通过的完整业务流程。

---

## 实验环境

| 组件 | 版本/配置 |
|------|----------|
| 操作系统 | Windows 11 |
| Web 服务器 | Apache 2.4（WampServer 集成环境） |
| 数据库 | MySQL 8.0+ |
| 开发语言 | PHP 8.0+ |
| 开发框架 | ThinkPHP 8.0（MVC 架构） |
| 前端框架 | Bootstrap 5.3 |
| 包管理器 | Composer |

---

## 功能模块

### 1. 用户认证与权限控制（RBAC）
- 四种角色：`admin`（系统管理员）、`data_admin`（基础数据管理员）、`cs`（客服）、`reviewer`（审核员）
- 基于 Session 的登录认证，密码使用 bcrypt 哈希存储
- 控制器层方法级权限校验（`requireRole()`），不同角色看到不同菜单和功能

### 2. 客户管理
- 客户基本信息 CRUD（中文名称、英文名称、简称、省市区、地址、负责人、银行信息等）
- 支持**多个业务联系人**（动态表单，可增删联系人行）
- 模糊搜索（按中文名称 / 英文名称 / 简称）
- 客户详情页展示关联的订单记录

### 3. 货物管理
- 货物基本信息 CRUD（名称、类型、包装、规格参数、存储条件）
- 规格参数：长 × 宽 × 高（cm）、重量（kg）
- 存储条件：保鲜温度（℃）、保质期（天）
- **单价**（元），订单中选择货物后自动填充
- 模糊搜索（按名称 / 类型）

### 4. 订单管理（核心模块）
- **订单工作流**：草稿 → 提交审核 → 审核通过 / 审核不通过
- 客服创建订单：选择客户后 **JS 自动填充**发货人信息，选择货物后**自动显示规格预览**
- 货物明细每行自动填充**单价**（从货物主数据读取），**实时计算小计金额**（数量 × 单价）
- 动态添加 / 删除订单货物明细行，每行独立显示单价、小计
- 订单编辑：仅草稿状态可编辑，客服只能编辑自己的订单
- 订单提交：草稿提交后变为待审核状态，客服不可再修改
- 终态保护：审核通过/不通过的订单任何人不可修改

### 5. 订单审核
- 审核员可查看待审核订单的完整信息
- 审核时可修改发货/收货信息（满足与客户沟通后修正的需求）
- 填写审核意见，选择"审核通过"或"审核不通过"
- 审核完成后记录审核人、审核时间、审核意见

### 6. 用户管理（系统管理员专属）
- 系统用户的增删改查，分配角色
- 编辑用户时密码留空则保持原密码
- 启用/禁用用户账号
- 不能删除当前登录用户自己

---

## 数据库设计

### E-R 模型

系统包含 6 张核心表，覆盖以下实体与联系：

```
客户 (Customer) ──1:N──→ 联系人 (CustomerContact)
客户 (Customer) ──1:N──→ 订单 (Order)
订单 (Order)     ──1:N──→ 订单明细 (OrderDetail)
货物 (Goods)     ──1:N──→ 订单明细 (OrderDetail)
用户 (User)      ──1:N──→ 订单.创建人 (created_by)
用户 (User)      ──1:N──→ 订单.审核人 (reviewer_id)
```

### 数据库表

| 表名 | 说明 | 关键字段 |
|------|------|---------|
| `oms_user` | 系统用户 | username, password(bcrypt), role(ENUM), status |
| `oms_customer` | 客户基本信息 | name_cn, name_en, short_name, 省市区, 负责人, 银行信息 |
| `oms_customer_contact` | 客户联系人 | customer_id(FK), name, title, mobile, phone, fax, email |
| `oms_goods` | 货物基本信息 | name, category, packaging, 尺寸, 重量, 保鲜温度, 保质期, **unit_price** |
| `oms_order` | 订单信息 | order_no(UNIQUE), customer_id(FK), 发货/收货信息, status(ENUM), 审核字段 |
| `oms_order_detail` | 订单货物明细 | order_id(FK), goods_id(FK), 货物快照字段, quantity, **unit_price**, **total_price** |

> **设计亮点**：订单明细表保存货物信息的**快照**（goods_name, category, packaging, 尺寸, 重量等），而非仅引用 goods_id。这确保历史订单数据不受后续货物信息修改的影响，保证数据的历史一致性。

### 数据库视图（3个）

| 视图 | 说明 |
|------|------|
| `v_order_pending_review` | 待审核订单视图（含客户名、创建人） |
| `v_customer_order_summary` | 客户订单汇总视图（按状态统计） |
| `v_order_detail_overview` | 订单明细概览视图（订单-客户-货物关联） |

### 订单状态工作流

```
draft (草稿) ──→ submitted (待审核) ──→ approved (审核通过)
                                     └─→ rejected (审核不通过)
```

---

## 快速启动

### 1. 环境要求
- PHP 8.0+
- MySQL 8.0+
- Apache（推荐 WampServer）
- Composer

### 2. 安装步骤

```bash
# 克隆项目
git clone https://github.com/yanghope1314/oms.git
cd oms

# 安装依赖（如果 vendor 目录为空）
composer install

# 配置环境变量
cp .env.example .env
# 编辑 .env 文件，填入你的数据库连接信息

# 导入数据库
mysql -u root -p < database.sql
# 或通过 phpMyAdmin 导入 database.sql
```

### 3. 配置 Apache

确保 Apache 的 `DocumentRoot` 指向项目的 `public/` 目录，或配置虚拟主机：

```
<VirtualHost *:80>
    DocumentRoot "C:/wamp64/www/oms/public"
    ServerName oms.local
</VirtualHost>
```

确保启用了 `mod_rewrite` 模块（URL 重写）。

### 4. 访问系统

```
http://localhost/oms/public/
```

### 5. 测试账号

| 角色 | 账号 | 密码 |
|------|------|------|
| 系统管理员 | admin | admin123 |
| 基础数据管理员 | data_admin | admin123 |
| 客服 | cs01 | admin123 |
| 审核员 | reviewer01 | admin123 |

---

## 关键技术实现

### 数据库连接（PDO / ORM）
通过 ThinkPHP 框架的 `config/database.php` 管理数据库连接参数，框架底层使用 PDO 扩展连接 MySQL。模型层继承 `think\Model` 基类获得完整 ORM 能力（关联查询、分页、自动时间戳）。

### 角色权限控制（RBAC）
在 `BaseController` 基类中定义 `requireRole()` 方法，各控制器方法执行前检查当前登录用户的角色。角色信息存储在 Session 中，每次请求验证。

### 订单状态工作流
采用有限状态机模式管理订单状态转换：
- 客服创建 → `draft`
- 客服提交 → `submitted`（提交后客服不可再编辑）
- 审核员审核 → `approved` / `rejected`（审核时可修改订单信息）
- 终态保护：`approved`/`rejected` 不可再修改

### 前端交互
- 选择客户自动填充发货信息（JavaScript 联动）
- 选择货物自动显示规格预览和**自动填充单价**
- 联系人 / 货物明细动态添加删除，**实时计算订单金额**

---

## 设计要点

1. **订单明细快照设计**：订单明细表保存货物信息的完整快照，确保历史订单数据不受后续货物信息修改的影响（以空间换时间，以冗余换稳定性）
2. **联系人独立建模**：联系人信息从客户表中独立出来，通过外键实现 1:N 联系
3. **角色枚举**：`user.role` 使用 MySQL ENUM 类型明确定义四种角色
4. **密码安全**：使用 `password_hash(PASSWORD_BCRYPT)` 加密存储
5. **级联删除**：订单删除时自动删除订单明细（`ON DELETE CASCADE`）
6. **价格支持**：货物主数据维护单价，订单明细自动填充并实时计算小计金额（前端 JS + 后端计算双保险）

---

## 课程设计信息

- **课程名称**：数据库原理
- **设计题目**：仓储和配送服务 — 订单管理系统（OMS）
- **院系**：航运经济与管理学院
- **专业**：大数据管理与应用
- **任课教师**：李朝辉
- **完成日期**：2026年6月

---

## 参考文献

1. 王珊. 数据库系统概论(第6版). 北京：高等教育出版社
2. ThinkPHP 8.0 官方开发文档
3. MySQL 8.0 Reference Manual
4. Bootstrap 5.3 Documentation

---

## License

Apache-2.0
