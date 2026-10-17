import request from './request';

// 商品相关API
export default {
    // 获取商品列表
    getProducts: (params = {}) => {
        // 构建查询字符串
        const queryString = Object.keys(params).length > 0 ? 
            '?' + Object.entries(params).map(([key, value]) => `${key}=${encodeURIComponent(value)}`).join('&') : '';
        console.log(`调用商品列表API: /api/manage/products${queryString}`);
        return request(`/api/manage/products${queryString}`, 'GET');
    },

    // 获取商品详情
    getProductDetail: (id) => {
        console.log(`调用商品详情API: /api/manage/products/${id}`);
        return request(`/api/manage/products/${id}`, 'GET');
    },

    // 获取商品分类列表
    getCategories: () => {
        console.log('调用分类列表API: /api/manage/categories');
        return request('/api/manage/categories', 'GET');
    },

    // 获取商品分类详情
    getCategoryDetail: (id) => {
        console.log(`调用分类详情API: /api/manage/categories/${id}`);
        return request(`/api/manage/categories/${id}`, 'GET');
    },

    // 获取热门商品（支持分页）
    getHotProducts: (limit = 4, page = 1) => {
        console.log(`调用热门商品API: /api/manage/products?type=hot&page=${page}&pageSize=${limit}`);
        return request(`/api/manage/products?type=hot&page=${page}&pageSize=${limit}`, 'GET');
    },

    // 获取新品（支持分页）
    getNewProducts: (limit = 3, page = 1) => {
        console.log(`调用新品商品API: /api/manage/products?type=new&page=${page}&pageSize=${limit}`);
        return request(`/api/manage/products?type=new&page=${page}&pageSize=${limit}`, 'GET');
    },

    // 获取特色商品（支持分页）
    getFeatureProducts: (limit = 2, page = 1) => {
        console.log(`调用特色商品API: /api/manage/products?type=feature&page=${page}&pageSize=${limit}`);
        return request(`/api/manage/products?type=feature&page=${page}&pageSize=${limit}`, 'GET');
    },

    // 获取分类商品
    getCategoryProducts: (categoryId, page = 1, pageSize = 10) => {
        console.log(`调用分类商品API: /api/manage/products?categoryId=${categoryId}&page=${page}&pageSize=${pageSize}`);
        return request(`/api/manage/products?categoryId=${categoryId}&page=${page}&pageSize=${pageSize}`, 'GET');
    },

    // 搜索商品
    searchProducts: (keyword, page = 1, pageSize = 10) => {
        console.log(`调用搜索商品API: /api/manage/products?keyword=${encodeURIComponent(keyword)}&page=${page}&pageSize=${pageSize}`);
        return request(`/api/manage/products?keyword=${encodeURIComponent(keyword)}&page=${page}&pageSize=${pageSize}`, 'GET');
    }
}; 