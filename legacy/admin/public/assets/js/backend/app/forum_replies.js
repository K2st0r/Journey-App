define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/forum_replies/index',
                    add_url: 'app/forum_replies/add',
                    edit_url: 'app/forum_replies/edit',
                    del_url: 'app/forum_replies/del',
                    multi_url: 'app/forum_replies/multi',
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
                        {field: 'post_id', title: '帖子ID'},
                        {field: 'content', title: '回复内容', formatter: function(value, row) {
                            // 截取内容显示，避免过长
                            if (value && value.length > 50) {
                                return value.substring(0, 50) + '...';
                            }
                            return value;
                        }},
                        {field: 'parent_id', title: '父回复ID', formatter: function(value) {
                            return value === 0 ? '直接回复' : value;
                        }},
                        {field: 'user_id', title: '用户ID'},
                        {field: 'user_name', title: '用户名称'},
                        {field: 'like_count', title: '点赞数', formatter: function(value) { return value || 0; }},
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