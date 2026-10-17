# 景点详情页优化计划

## 现状分析

目前`/pages/guide/detail.vue`页面存在以下问题：
1. 景点标签（tags）使用的是硬编码数据，虽然数据库已有`category_id`字段，但前端未充分利用
2. 建筑特色（features）部分使用的是硬编码数据
3. 参观信息（openingHours、ticketPrice等）部分同样使用硬编码数据

## 改进方案

### 1. 景点标签（tags）优化

#### 数据库部分
- 已有`category_id`单一分类字段，需要扩展为支持多标签
- 建议在`buildings`表中添加`tags`字段，类型为VARCHAR或TEXT，存储JSON格式的标签数组

```sql
ALTER TABLE buildings ADD COLUMN tags TEXT COMMENT '景点标签，JSON格式数组';
```

#### 后端API部分
- 在`buildings.php`的`getBuildingDetail`函数中，增加对标签的处理
- 通过`category_id`查询对应的分类名称
- 将`tags`字段解析为数组返回给前端

#### 前端部分
- 修改`detail.vue`中的`loadSpotDetail`方法，从API响应中获取标签数据
- 更新模板展示，确保正确显示多个标签

### 2. 建筑特色（features）优化

#### 数据库部分
- 在`buildings`表中添加`features`字段，使用TEXT类型，存储JSON格式的特色数据

```sql
ALTER TABLE buildings ADD COLUMN features TEXT COMMENT '建筑特色，JSON格式数组，包含title和description';
```

#### 后端API部分
- 在`buildings.php`的`getBuildingDetail`函数中，将`features`字段解析并返回
- 确保JSON格式正确，包含`title`和`description`属性

#### 前端部分
- 修改`detail.vue`中的`loadSpotDetail`方法，使用API返回的`features`数据
- 只有在API未返回`features`数据时，才使用备用数据

### 3. 参观信息优化

#### 数据库部分
- 在`buildings`表中添加以下字段：

```sql
ALTER TABLE buildings 
ADD COLUMN opening_hours VARCHAR(100) COMMENT '开放时间',
ADD COLUMN ticket_price VARCHAR(100) COMMENT '门票价格',
ADD COLUMN suggested_visit_time VARCHAR(50) COMMENT '建议游玩时间',
ADD COLUMN best_season VARCHAR(50) COMMENT '最佳季节';
```

#### 后端API部分
- 在`buildings.php`的`getBuildingDetail`函数中，将新添加的字段返回给前端
- 确保字段名称符合前端命名规范（驼峰式）

#### 前端部分
- 修改`detail.vue`中的`loadSpotDetail`方法，使用API返回的参观信息
- 只有在API数据缺失时才使用默认值

## 实施步骤

1. 数据库架构更新
   - 执行上述SQL语句添加新字段
   - 为现有记录填充合适的数据

2. 后端API更新
   - 修改`api-back/manage/buildings.php`中的`getBuildingDetail`函数
   - 确保正确解析和返回新添加的字段

3. 前端代码更新
   - 修改`pages/guide/detail.vue`的`loadSpotDetail`方法
   - 优先使用API返回的数据，仅在缺失时使用备用数据

## 预期效果

完成以上修改后，景点详情页将能够：
- 显示从数据库获取的真实标签信息，而不是硬编码数据
- 展示每个建筑特有的特色内容，提高用户体验
- 展示准确的参观信息，使用户获得实用的旅行参考

这些改进将大大增强用户体验，使应用展示的信息更加真实、准确、有用。 