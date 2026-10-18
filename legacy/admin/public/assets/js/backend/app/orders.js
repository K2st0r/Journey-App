define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/orders/index',
                    add_url: 'app/orders/add',
                    edit_url: 'app/orders/edit',
                    del_url: 'app/orders/del',
                    multi_url: 'app/orders/multi',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                columns: [
                    [
                        {field: 'state', checkbox: true},
                        {field: 'id', title: 'ID'},
                        {field: 'order_no', title: '订单号'},
                        {field: 'user_id', title: '用户ID'},
                        {field: 'total_amount', title: '订单总金额', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'pay_amount', title: '实付金额', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'status', title: '订单状态', searchList: {"0":"待付款","1":"待发货","2":"待收货","3":"已完成","4":"已取消"}, formatter: Table.api.formatter.status},
                        {field: 'receiver_name', title: '收货人'},
                        {field: 'receiver_phone', title: '收货人电话'},
                        {field: 'create_time', title: '创建时间', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {field: 'operate', title: '操作', table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            Form.api.bindevent($("form[role=form]"));
        },
        edit: function () {
            Form.api.bindevent($("form[role=form]"));
        }
    };
    return Controller;
});