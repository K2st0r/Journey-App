define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/heritage/index',
                    add_url: 'app/heritage/add',
                    edit_url: 'app/heritage/edit',
                    del_url: 'app/heritage/del',
                    multi_url: 'app/heritage/multi',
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
                        {field: 'name', title: '文物名称'},
                        {field: 'image', title: '主图片'},
                        {field: 'period', title: '朝代/时期'},
                        {field: 'location', title: '位置'},
                        {field: 'category_id', title: '分类', searchList: {"1":"陶瓷","2":"古建筑","3":"革命遗产","4":"陶瓷器","5":"青铜器"}, formatter: Table.api.formatter.normal},
                        {field: 'rating', title: '综合评分', formatter: Table.api.formatter.price},
                        {field: 'is_new', title: '是否新增', searchList: {"0":"普通","1":"新增"}, formatter: Table.api.formatter.status},
                        {field: 'is_featured', title: '是否推荐', searchList: {"0":"普通","1":"推荐"}, formatter: Table.api.formatter.status},
                        {field: 'view_count', title: '浏览次数'},
                        {field: 'favorite_count', title: '收藏次数'},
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
