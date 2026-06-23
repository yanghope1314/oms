<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Order as OrderModel;
use app\model\OrderDetail;
use app\model\Customer as CustomerModel;
use app\model\Goods as GoodsModel;
use think\facade\View;

class Order extends BaseController
{
    /** Order list — role-based filter */
    public function index()
    {
        $this->requireLogin();
        $role   = $this->user['role'];
        $keyword = input('get.keyword', '');
        $status  = input('get.status', '');

        $query = OrderModel::with(['customer', 'creator', 'reviewer']);
        if (!empty($keyword)) {
            $query->where('order_no|sender_name|receiver_name', 'like', "%{$keyword}%");
        }
        if (!empty($status)) {
            $query->where('status', $status);
        }
        // CS sees own orders; reviewer sees submitted+; data_admin readonly
        if ($role === 'cs') {
            $query->where('created_by', $this->user['id']);
        } elseif ($role === 'data_admin') {
            // data_admin can view but not create orders (readonly)
        }

        $list = $query->order('id', 'desc')->paginate(15);

        View::assign('list', $list);
        View::assign('keyword', $keyword);
        View::assign('status', $status);
        View::assign('role', $role);
        return View::fetch();
    }

    /** Create order page */
    public function add()
    {
        $this->requireRole(['admin', 'cs']);
        $customers = CustomerModel::where('status', 1)->order('name_cn')->select();
        $goodsList = GoodsModel::where('status', 1)->order('name')->select();
        View::assign('customers', $customers);
        View::assign('goodsList', $goodsList);
        return View::fetch();
    }

    /** Save new order */
    public function save()
    {
        $this->requireRole(['admin', 'cs']);
        $data = input('post.');

        // Server-side validation
        $customerId = intval($data['customer_id'] ?? 0);
        if ($customerId <= 0) {
            $this->redirectWith('/order/add', '请选择一个客户', 'error');
        }
        $receiverName = trim($data['receiver_name'] ?? '');
        if ($receiverName === '') {
            $this->redirectWith('/order/add', '请填写收货人姓名', 'error');
        }
        $receiverAddress = trim($data['receiver_address'] ?? '');
        if ($receiverAddress === '') {
            $this->redirectWith('/order/add', '请填写收货地址', 'error');
        }

        try {
            $orderNo = OrderModel::generateOrderNo();
            $order = OrderModel::create([
                'order_no'        => $orderNo,
                'customer_id'     => $customerId,
                'order_date'      => $data['order_date'] ?? date('Y-m-d'),
                'sender_name'     => $data['sender_name'] ?? '',
                'sender_phone'    => $data['sender_phone'] ?? '',
                'sender_address'  => $data['sender_address'] ?? '',
                'sender_region'   => $data['sender_region'] ?? '',
                'sender_email'    => $data['sender_email'] ?? '',
                'receiver_name'   => $receiverName,
                'receiver_phone'  => $data['receiver_phone'] ?? '',
                'receiver_address'=> $receiverAddress,
                'receiver_region' => $data['receiver_region'] ?? '',
                'receiver_email'  => $data['receiver_email'] ?? '',
                'status'          => 'draft',
                'created_by'      => $this->user['id'],
            ]);

            // Save order details
            $goodsIds   = input('post.goods_id/a', []);
            $quantities = input('post.quantity/a', []);
            $unitPrices = input('post.unit_price/a', []);
            $remarks    = input('post.remark/a', []);
            foreach ($goodsIds as $i => $gid) {
                if (empty($gid)) continue;
                $goods = GoodsModel::find($gid);
                if ($goods) {
                    $qty = (int)($quantities[$i] ?? 1);
                    $up  = ($unitPrices[$i] ?? '') !== '' ? floatval($unitPrices[$i]) : floatval($goods->unit_price ?? 0);
                    OrderDetail::create([
                        'order_id'    => $order->id,
                        'goods_id'    => $goods->id,
                        'goods_name'  => $goods->name,
                        'category'    => $goods->category,
                        'packaging'   => $goods->packaging,
                        'unit'        => $goods->unit,
                        'length'      => $goods->length,
                        'width'       => $goods->width,
                        'height'      => $goods->height,
                        'weight'      => $goods->weight,
                        'temp'        => $goods->temp,
                        'shelf_life'  => $goods->shelf_life,
                        'quantity'    => $qty,
                        'unit_price'  => $up,
                        'total_price' => round($up * $qty, 2),
                        'remark'      => $remarks[$i] ?? '',
                    ]);
                }
            }

            $this->redirectWith('/order', '订单 ' . $orderNo . ' 创建成功', 'success');
        } catch (\Exception $e) {
            $this->redirectWith('/order/add', '保存失败：' . $e->getMessage(), 'error');
        }
    }

    /** Edit order (only draft status) */
    public function edit($id)
    {
        $this->requireRole(['admin', 'cs']);
        $order = OrderModel::with('details')->findOrEmpty($id);
        if ($order->isEmpty()) {
            $this->redirectWith('/order', '订单不存在', 'error');
        }
        if ($order->status !== 'draft') {
            $this->redirectWith('/order', '只有草稿状态的订单可以编辑', 'error');
        }
        // CS can only edit own orders
        if ($this->user['role'] === 'cs' && $order->created_by != $this->user['id']) {
            $this->redirectWith('/order', '您只能编辑自己的订单', 'error');
        }
        $customers = CustomerModel::where('status', 1)->order('name_cn')->select();
        $goodsList = GoodsModel::where('status', 1)->order('name')->select();
        View::assign('row', $order);
        View::assign('customers', $customers);
        View::assign('goodsList', $goodsList);
        return View::fetch();
    }

    /** Update order */
    public function update()
    {
        $this->requireRole(['admin', 'cs']);
        $id = input('post.id/d', 0);
        $order = OrderModel::findOrEmpty($id);
        if ($order->isEmpty() || $order->status !== 'draft') {
            $this->redirectWith('/order', '订单不可编辑', 'error');
        }
        if ($this->user['role'] === 'cs' && $order->created_by != $this->user['id']) {
            $this->redirectWith('/order', '您只能编辑自己的订单', 'error');
        }

        try {
            $order->save(input('post.'));

            // Replace order details
            OrderDetail::where('order_id', $id)->delete();
            $goodsIds   = input('post.goods_id/a', []);
            $quantities = input('post.quantity/a', []);
            $unitPrices = input('post.unit_price/a', []);
            $remarks    = input('post.remark/a', []);
            foreach ($goodsIds as $i => $gid) {
                if (empty($gid)) continue;
                $goods = GoodsModel::find($gid);
                if ($goods) {
                    $qty = (int)($quantities[$i] ?? 1);
                    $up  = ($unitPrices[$i] ?? '') !== '' ? floatval($unitPrices[$i]) : floatval($goods->unit_price ?? 0);
                    OrderDetail::create([
                        'order_id'    => $order->id,
                        'goods_id'    => $goods->id,
                        'goods_name'  => $goods->name,
                        'category'    => $goods->category,
                        'packaging'   => $goods->packaging,
                        'unit'        => $goods->unit,
                        'length'      => $goods->length,
                        'width'       => $goods->width,
                        'height'      => $goods->height,
                        'weight'      => $goods->weight,
                        'temp'        => $goods->temp,
                        'shelf_life'  => $goods->shelf_life,
                        'quantity'    => $qty,
                        'unit_price'  => $up,
                        'total_price' => round($up * $qty, 2),
                        'remark'      => $remarks[$i] ?? '',
                    ]);
                }
            }

            $this->redirectWith('/order', '订单更新成功', 'success');
        } catch (\Exception $e) {
            $this->redirectWith('/order/edit/' . $id, '更新失败：' . $e->getMessage(), 'error');
        }
    }

    /** Submit order for review */
    public function submit($id)
    {
        $this->requireRole(['admin', 'cs']);
        $order = OrderModel::findOrEmpty($id);
        if ($order->isEmpty() || $order->status !== 'draft') {
            $this->redirectWith('/order', '只有草稿状态的订单可以提交审核', 'error');
        }
        if ($this->user['role'] === 'cs' && $order->created_by != $this->user['id']) {
            $this->redirectWith('/order', '您只能提交自己的订单', 'error');
        }
        $order->save(['status' => 'submitted']);
        $this->redirectWith('/order', '订单已提交审核', 'success');
    }

    /** Delete order (only draft, own or admin) */
    public function delete($id)
    {
        $this->requireRole(['admin', 'cs']);
        $order = OrderModel::findOrEmpty($id);
        if ($order->isEmpty()) {
            $this->redirectWith('/order', '订单不存在', 'error');
        }
        if ($order->status !== 'draft') {
            $this->redirectWith('/order', '只有草稿状态的订单可以删除', 'error');
        }
        if ($this->user['role'] === 'cs' && $order->created_by != $this->user['id']) {
            $this->redirectWith('/order', '您只能删除自己的订单', 'error');
        }
        // Delete details first, then order
        OrderDetail::where('order_id', $id)->delete();
        $order->delete();
        $this->redirectWith('/order', '订单 ' . $order->order_no . ' 已删除', 'success');
    }

    /** Order detail view */
    public function detail($id)
    {
        $this->requireLogin();
        $order = OrderModel::with(['customer', 'details', 'creator', 'reviewer'])->findOrEmpty($id);
        if ($order->isEmpty()) {
            $this->redirectWith('/order', '订单不存在', 'error');
        }
        View::assign('row', $order);
        return View::fetch();
    }

    /** Review page (审核员) */
    public function review($id)
    {
        $this->requireRole(['admin', 'reviewer']);
        $order = OrderModel::with(['customer', 'details', 'creator'])->findOrEmpty($id);
        if ($order->isEmpty()) {
            $this->redirectWith('/order', '订单不存在', 'error');
        }
        View::assign('row', $order);
        return View::fetch();
    }

    /** Handle review action */
    public function doReview()
    {
        $this->requireRole(['admin', 'reviewer']);
        $id      = input('post.id/d', 0);
        $action  = input('post.action', ''); // approve or reject
        $comment = input('post.review_comment', '');
        $editData = input('post.edit_data/a', []);

        $order = OrderModel::findOrEmpty($id);
        if ($order->isEmpty() || $order->status !== 'submitted') {
            $this->redirectWith('/order', '订单不可审核', 'error');
        }

        // Reviewer can modify order data before approving/rejecting
        if (!empty($editData)) {
            $order->save($editData);
        }

        $newStatus = $action === 'approve' ? 'approved' : 'rejected';
        $order->save([
            'status'         => $newStatus,
            'reviewer_id'    => $this->user['id'],
            'review_comment' => $comment,
            'review_time'    => date('Y-m-d H:i:s'),
        ]);

        $msg = $action === 'approve' ? '审核通过' : '审核不通过';
        $this->redirectWith('/order', '订单 ' . $order->order_no . ' ' . $msg, 'success');
    }
}
