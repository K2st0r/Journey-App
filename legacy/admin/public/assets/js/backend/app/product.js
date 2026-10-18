define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/product/index',
                    add_url: 'app/product/add',
                    edit_url: 'app/product/edit',
                    del_url: 'app/product/del',
                    multi_url: 'app/product/multi',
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
                        {field: 'name', title: '商品名称'},
                        {field: 'category_id', title: '商品分类', searchList: {"1":"趣味文创","2":"特产美食","3":"特色非遗"}, formatter: function(value, row, index) {
                            var categoryMap = {"1":"趣味文创","2":"特产美食","3":"特色非遗"};
                            return categoryMap[value] || '未知分类';
                        }},
                        {field: 'price', title: '商品价格', formatter: function(value, row, index) {
                            return '¥' + parseFloat(value).toFixed(2);
                        }},
                        {field: 'original_price', title: '原价', formatter: function(value, row, index) {
                            return value ? '¥' + parseFloat(value).toFixed(2) : '-';
                        }},
                        {field: 'stock', title: '库存'},
                        {field: 'sales', title: '销量'},
                        {field: 'status', title: '状态', searchList: {"0":"下架","1":"上架"}, formatter: Table.api.formatter.status},
                        {field: 'is_featured', title: '特色商品', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
                        {field: 'rating', title: '评分', formatter: function(value, row, index) {
                            return parseFloat(value).toFixed(1) + '分';
                        }},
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