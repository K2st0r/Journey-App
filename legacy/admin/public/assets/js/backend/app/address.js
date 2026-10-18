define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/address/index',
                    add_url: 'app/address/add',
                    edit_url: 'app/address/edit',
                    del_url: 'app/address/del',
                    multi_url: 'app/address/multi',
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
                        {field: 'user_id', title: '用户ID'},
                        {field: 'name', title: '收货人姓名'},
                        {field: 'phone', title: '收货人电话'},
                        {field: 'province', title: '省份'},
                        {field: 'city', title: '城市'},
                        {field: 'district', title: '区县'},
                        {field: 'detail', title: '详细地址'},
                        {field: 'is_default', title: '是否默认地址', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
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