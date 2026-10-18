define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/ticket_refunds/index',
                    add_url: 'app/ticket_refunds/add',
                    edit_url: 'app/ticket_refunds/edit',
                    del_url: 'app/ticket_refunds/del',
                    multi_url: 'app/ticket_refunds/multi',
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
                        {field: 'refund_no', title: '退款流水号'},
                        {field: 'refund_amount', title: '退款金额', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'status', title: '退款状态', searchList: {"0":"申请中","1":"退款中","2":"已退款","3":"退款失败"}, formatter: Table.api.formatter.status},
                        {field: 'reason', title: '退款原因'},
                        {field: 'refund_time', title: '退款时间', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange'},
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