define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/tickets/index',
                    add_url: 'app/tickets/add',
                    edit_url: 'app/tickets/edit',
                    del_url: 'app/tickets/del',
                    multi_url: 'app/tickets/multi',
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
                        {field: 'name', title: '门票名称'},
                        {field: 'price', title: '门票价格', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'stock', title: '库存'},
                        {field: 'daily_limit', title: '每日限购'},
                        {field: 'status', title: '状态', searchList: {"0":"停售","1":"在售"}, formatter: Table.api.formatter.status},
                        {field: 'badge', title: '票种标签'},
                        {field: 'is_vip', title: 'VIP票', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
                        {field: 'is_discount', title: '折扣票', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
                        {field: 'is_holiday', title: '假日票', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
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