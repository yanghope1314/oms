<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\model\Customer as CustomerModel;
use app\model\CustomerContact;
use think\facade\View;

class Customer extends BaseController
{
    /** List all customers with fuzzy search */
    public function index()
    {
        $this->requireRole(['admin', 'data_admin']);

        $keyword = input('get.keyword', '');
        $query = CustomerModel::where('status', 1)->with('contacts');
        if (!empty($keyword)) {
            $query->where('name_cn|name_en|short_name', 'like', "%{$keyword}%");
        }
        $list = $query->order('id', 'desc')->paginate(15);

        View::assign('list', $list);
        View::assign('keyword', $keyword);
        return View::fetch();
    }

    /** Add page */
    public function add()
    {
        $this->requireRole(['admin', 'data_admin']);
        return View::fetch();
    }

    /** Save new customer */
    public function save()
    {
        $this->requireRole(['admin', 'data_admin']);
        $data = input('post.');
        $customer = CustomerModel::create($data, ['name_cn','name_en','short_name',
            'province','city','district','manager','manager_phone','address','email',
            'zip_code','bank_name','bank_account','status']);

        // Save contacts
        $this->saveContacts($customer->id, input('post.contacts/a', []));

        $this->redirectWith('/customer', '客户添加成功', 'success');
    }

    /** Edit page */
    public function edit($id)
    {
        $this->requireRole(['admin', 'data_admin']);
        $customer = CustomerModel::with('contacts')->findOrEmpty($id);
        if ($customer->isEmpty()) {
            $this->redirectWith('/customer', '客户不存在', 'error');
        }
        View::assign('row', $customer);
        return View::fetch();
    }

    /** Update customer */
    public function update()
    {
        $this->requireRole(['admin', 'data_admin']);
        $id = input('post.id/d', 0);
        $customer = CustomerModel::findOrEmpty($id);
        if ($customer->isEmpty()) {
            $this->redirectWith('/customer', '客户不存在', 'error');
        }
        $customer->save(input('post.'));
        // Re-save contacts: delete old, insert new
        CustomerContact::where('customer_id', $id)->delete();
        $this->saveContacts($id, input('post.contacts/a', []));
        $this->redirectWith('/customer', '客户更新成功', 'success');
    }

    /** Delete customer (soft) */
    public function delete($id)
    {
        $this->requireRole(['admin', 'data_admin']);
        $customer = CustomerModel::findOrEmpty($id);
        if (!$customer->isEmpty()) {
            $customer->save(['status' => 0]);
        }
        $this->redirectWith('/customer', '客户已删除', 'success');
    }

    /** Detail page */
    public function detail($id)
    {
        $this->requireRole(['admin', 'data_admin', 'cs']);
        $customer = CustomerModel::with(['contacts', 'orders'])->findOrEmpty($id);
        if ($customer->isEmpty()) {
            $this->redirectWith('/customer', '客户不存在', 'error');
        }
        View::assign('row', $customer);
        return View::fetch();
    }

    /** Helper: save contacts for a customer */
    private function saveContacts(int $customerId, array $contacts)
    {
        foreach ($contacts as $c) {
            if (!empty($c['name'])) {
                CustomerContact::create([
                    'customer_id' => $customerId,
                    'name'  => $c['name'] ?? '',
                    'title' => $c['title'] ?? '',
                    'mobile'=> $c['mobile'] ?? '',
                    'phone' => $c['phone'] ?? '',
                    'fax'   => $c['fax'] ?? '',
                    'email' => $c['email'] ?? '',
                ]);
            }
        }
    }
}
