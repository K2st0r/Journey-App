define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/cultural_activities/index',
                    add_url: 'app/cultural_activities/add',
                    edit_url: 'app/cultural_activities/edit',
                    del_url: 'app/cultural_activities/del',
                    multi_url: 'app/cultural_activities/multi',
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
                        {field: 'name', title: '活动名称'},
                        {field: 'address', title: '地址'},
                        {field: 'date_start', title: '开始时间', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {field: 'date_end', title: '结束时间', formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {field: 'price', title: '价格', formatter: Table.api.formatter.price},
                        {field: 'city', title: '城市'},
                        {field: 'type_id', title: '活动类型', searchList: {"0":"未分类","1":"展览","2":"非遗体验","3":"传统表演","4":"讲座","5":"手工坊"}, formatter: Table.api.formatter.normal},
                        {field: 'status', title: '状态', searchList: {"0":"已结束","1":"正常"}, formatter: Table.api.formatter.status},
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
