import request from './request.js'

// 购物车相关API
export default {
    // 获取购物车列表
    getCartItems() {
        return request('/api/manage/cart', 'GET')
    },
    
    // 获取购物车商品数量
    getCartCount() {
        return request('/api/manage/cart/count', 'GET')
    },
    
    // 添加商品到购物车
    addToCart(productId, quantity = 1) {
        return request('/api/manage/cart', 'POST', {
            productId,
            quantity
        })
    },
    
    // 更新购物车商品数量
    updateCartQuantity(productId, quantity) {
        return request('/api/manage/cart', 'PUT', {
            productId,
            quantity
        })
    },
    
    // 更新购物车商品选中状态
    updateCartSelection(productId, selected) {
        return request('/api/manage/cart', 'PUT', {
            productId,
            selected
        })
    },
    
    // 批量更新购物车商品选中状态
    updateAllCartSelection(selected) {
        return request('/api/manage/cart/all', 'PUT', {
            selected
        })
    },
    
    // 删除购物车商品
    removeFromCart(productId) {
        return request(`/api/manage/cart?productId=${productId}`, 'DELETE')
    },
    
    // 清空购物车
    clearCart() {
        return request('/api/manage/cart/all', 'DELETE')
    }
} 