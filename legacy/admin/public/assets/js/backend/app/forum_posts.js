define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/forum_posts/index',
                    add_url: 'app/forum_posts/add',
                    edit_url: 'app/forum_posts/edit',
                    del_url: 'app/forum_posts/del',
                    multi_url: 'app/forum_posts/multi',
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
                        {field: 'title', title: '帖子标题'},
                        {field: 'user_name', title: '发布用户'},
                        {field: 'category_id', title: '分类ID'},
                        {field: 'view_count', title: '查看次数', formatter: function(value) { return value || 0; }},
                        {field: 'like_count', title: '点赞数', formatter: function(value) { return value || 0; }},
                        {field: 'reply_count', title: '回复数', formatter: function(value) { return value || 0; }},
                        {field: 'is_top', title: '是否置顶', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
                        {field: 'is_essence', title: '是否精华', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
                        {field: 'status', title: '状态', searchList: {"0":"删除","1":"正常"}, formatter: Table.api.formatter.status},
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