define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/ticket_orders/index',
                    add_url: 'app/ticket_orders/add',
                    edit_url: 'app/ticket_orders/edit',
                    del_url: 'app/ticket_orders/del',
                    multi_url: 'app/ticket_orders/multi',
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
                        {field: 'order_no', title: '订单编号'},
                        {field: 'user_id', title: '用户ID'},
                        {field: 'ticket_id', title: '门票ID'},
                        {field: 'quantity', title: '购买数量'},
                        {field: 'total_price', title: '订单总价', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'visit_date', title: '参观日期', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange'},
                        {field: 'visitor_name', title: '访客姓名'},
                        {field: 'visitor_phone', title: '访客手机号'},
                        {field: 'status', title: '订单状态', searchList: {"0":"待支付","1":"支付中","2":"已支付/待使用","3":"已取消","4":"已过期","5":"退款中","6":"已退款","7":"已使用"}, formatter: Table.api.formatter.status},
                        {field: 'created_at', title: '创建时间', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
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