define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'app/buildings/index',
                    add_url: 'app/buildings/add',
                    edit_url: 'app/buildings/edit',
                    del_url: 'app/buildings/del',
                    multi_url: 'app/buildings/multi',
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
                        {field: 'name', title: '建筑名称'},
                        {field: 'category_id', title: '景点分类', searchList: {"0":"全部","1":"海滨景观","2":"历史古迹","3":"山水风光","4":"文化场馆","5":"宗教建筑","6":"乡村旅游","7":"现代建筑"}, formatter: Table.api.formatter.status},
                        {field: 'location', title: '地理位置'},
                        {field: 'visit_count', title: '访问量'},
                        {field: 'status', title: '状态', searchList: {"0":"下架","1":"上架"}, formatter: Table.api.formatter.status},
                        {field: 'is_featured', title: '热门', searchList: {"0":"否","1":"是"}, formatter: Table.api.formatter.status},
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