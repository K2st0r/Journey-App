<template>
	<view class="cart-container" :class="{ 'empty-cart-container': !cartData.items.length }">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<text class="title">购物车</text>
		</view>

		<!-- 空购物车提示 -->
		<view class="empty-cart" v-if="!cartData.items.length" :style="{ paddingTop: statusBarHeight + 88 + 'px' }">
			<image src="/static/mall/empty-cart.png" mode="aspectFit"></image>
			<text>购物车还是空的</text>
			<button class="go-shopping" @tap="goToMall">去逛逛</button>
		</view>

		<!-- 购物车列表 -->
		<view v-else class="cart-content" :style="{ paddingTop: statusBarHeight + 60 + 'px' }">
			<!-- 全选 -->
			<view class="select-all">
				<view class="checkbox" @tap="toggleSelectAll">
					<uni-icons :type="isAllSelected ? 'checkbox-filled' : 'circle'" size="20" color="#2196F3"></uni-icons>
					<text>全选</text>
				</view>
				<text class="edit" @tap="toggleEdit">{{ isEditing ? '完成' : '编辑' }}</text>
			</view>

			<!-- 商品列表 -->
			<scroll-view class="cart-list" scroll-y="true" 
				:style="{ height: `calc(100vh - ${statusBarHeight + 88 + 70}px - 100rpx)` }">
				<view class="cart-items">
					<view class="cart-item" v-for="(item, index) in cartData.items" :key="index">
						<view class="checkbox" @tap="toggleSelect(item)">
							<uni-icons :type="item.selected ? 'checkbox-filled' : 'circle'" size="20" color="#2196F3"></uni-icons>
						</view>
						<image :src="item.image" mode="aspectFill" @tap="goToDetail(item.id)"></image>
						<view class="item-info">
							<text class="name">{{ item.name }}</text>
							<view class="price-quantity">
								<text class="price">¥{{ item.price }}</text>
								<view class="quantity-control" v-if="!isEditing">
									<text class="minus" @tap="updateQuantity(item, -1)">-</text>
									<input type="number" v-model="item.quantity" @blur="validateQuantity(item)" />
									<text class="plus" @tap="updateQuantity(item, 1)">+</text>
								</view>
							</view>
						</view>
						<uni-icons v-if="isEditing" type="trash" size="20" color="#FF5252" @tap="removeItem(item)"></uni-icons>
					</view>
				</view>
			</scroll-view>
		</view>

		<!-- 底部结算栏 -->
		<view class="bottom-bar" v-if="cartData.items.length">
			<view class="total-section">
				<text class="total-text">合计：</text>
				<text class="total-amount">¥{{ cartData.total.toFixed(2) }}</text>
			</view>
			<button class="checkout-btn" 
				:disabled="!selectedItems.length"
				@tap="goToCheckout">
				结算({{ selectedItems.length }})
			</button>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				cartData: {
					items: [],
					total: 0
				},
				isEditing: false
			}
		},
		computed: {
			isAllSelected() {
				return this.cartData.items.length > 0 && this.cartData.items.every(item => item.selected)
			},
			selectedItems() {
				return this.cartData.items.filter(item => item.selected)
			}
		},
		onLoad() {
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync()
			this.statusBarHeight = systemInfo.statusBarHeight
			
			// 加载购物车数据
			this.loadCartData()
		},
		onShow() {
			// 每次显示时重新加载购物车数据
			this.loadCartData()
		},
		methods: {
			// 加载购物车数据
			async loadCartData() {
				console.log('开始加载购物车数据...');
				
				// 检查用户是否登录
				const token = uni.getStorageSync('token');
				const userInfo = uni.getStorageSync('userInfo');
				
				if (!token || !userInfo) {
					console.log('用户未登录，清空购物车');
					this.cartData = { items: [], total: 0 };
					return;
				}
				
				try {
					const res = await api.cart.getCartItems();
					console.log('购物车API响应:', res);
					
					if (res.code === 200) {
						// 处理图片URL
						const items = res.data.items.map(item => ({
							...item,
							image: this.getImageUrl(item.image)
						}));
						
						this.cartData = {
							items: items,
							total: res.data.total || 0
						};
						
						console.log('购物车数据加载完成:', this.cartData);
					} else {
						console.warn('获取购物车失败:', res.message);
						uni.showToast({
							title: res.message || '获取购物车失败',
							icon: 'none'
						});
					}
				} catch (err) {
					console.error('加载购物车数据失败:', err);
					uni.showToast({
						title: '网络错误，请稍后重试',
						icon: 'none'
					});
				}
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) return '/static/default-product.png';
				if (image.startsWith('http')) return image;
				if (image.startsWith('/static')) return image;
				const baseURL = 'https://api.zwolno.icu';
				return `${baseURL}${image}`;
			},
			
			// 切换编辑模式
			toggleEdit() {
				this.isEditing = !this.isEditing
			},
			
			// 切换全选
			async toggleSelectAll() {
				const newState = !this.isAllSelected
				
				try {
					// 批量更新所有商品的选中状态
					const updatePromises = this.cartData.items.map(item => 
						api.cart.updateCartSelection(item.id, newState)
					);
					
					await Promise.all(updatePromises);
					
					// 重新加载购物车数据
					await this.loadCartData();
					
				} catch (err) {
					console.error('切换全选状态失败:', err);
					uni.showToast({
						title: '操作失败，请重试',
						icon: 'none'
					});
				}
			},
			
			// 切换单个商品选中状态
			async toggleSelect(item) {
				try {
					const res = await api.cart.updateCartSelection(item.id, !item.selected);
					
					if (res.code === 200) {
						// 重新加载购物车数据以更新状态和总价
						await this.loadCartData();
					} else {
						uni.showToast({
							title: res.message || '操作失败',
							icon: 'none'
						});
					}
				} catch (err) {
					console.error('切换选中状态失败:', err);
					uni.showToast({
						title: '网络错误，请重试',
						icon: 'none'
					});
				}
			},
			
			// 更新商品数量
			async updateQuantity(item, delta) {
				const newQuantity = Math.max(1, item.quantity + delta)
				
				try {
					const res = await api.cart.updateCartQuantity(item.id, newQuantity);
					
					if (res.code === 200) {
						// 重新加载购物车数据
						await this.loadCartData();
					} else {
						uni.showToast({
							title: res.message || '更新失败',
							icon: 'none'
						});
					}
				} catch (err) {
					console.error('更新商品数量失败:', err);
					uni.showToast({
						title: '网络错误，请重试',
						icon: 'none'
					});
				}
			},
			
			// 验证输入的数量
			async validateQuantity(item) {
				const quantity = Math.max(1, parseInt(item.quantity) || 1)
				
				try {
					const res = await api.cart.updateCartQuantity(item.id, quantity);
					
					if (res.code === 200) {
						// 重新加载购物车数据
						await this.loadCartData();
					} else {
						uni.showToast({
							title: res.message || '更新失败',
							icon: 'none'
						});
					}
				} catch (err) {
					console.error('验证商品数量失败:', err);
					uni.showToast({
						title: '网络错误，请重试',
						icon: 'none'
					});
				}
			},
			
			// 删除商品
			removeItem(item) {
				uni.showModal({
					title: '提示',
					content: '确定要删除这个商品吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								const deleteRes = await api.cart.removeFromCart(item.id);
								
								if (deleteRes.code === 200) {
									uni.showToast({
										title: '删除成功',
										icon: 'success'
									});
									// 重新加载购物车数据
									await this.loadCartData();
								} else {
									uni.showToast({
										title: deleteRes.message || '删除失败',
										icon: 'none'
									});
								}
							} catch (err) {
								console.error('删除商品失败:', err);
								uni.showToast({
									title: '网络错误，请重试',
									icon: 'none'
								});
							}
						}
					}
				})
			},
			
			// 跳转到商品详情
			goToDetail(id) {
				uni.navigateTo({
					url: `/pages/mall/detail?id=${id}`
				})
			},
			
			// 跳转到商城
			goToMall() {
				uni.switchTab({
					url: '/pages/mall/mall'
				})
			},
			
			// 跳转到结算页面
			goToCheckout() {
				if (this.selectedItems.length === 0) {
					uni.showToast({
						title: '请选择要结算的商品',
						icon: 'none'
					})
					return
				}
				
				// 将选中的商品数据转换为 JSON 字符串
				const itemStr = encodeURIComponent(JSON.stringify(this.selectedItems));
				
				uni.navigateTo({
					url: `/pages/mall/checkout?items=${itemStr}`
				})
			}
		}
	}
</script>

<style lang="scss">
	.cart-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		position: relative;
		
		.header {
			position: fixed;
			left: 0;
			right: 0;
			z-index: 100;
			height: 88rpx;
			background: linear-gradient(135deg, #2196F3, #1976D2);
			display: flex;
			align-items: center;
			justify-content: center;
			box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);
			
			.title {
				font-size: 32rpx;
				font-weight: bold;
				color: #fff;
				text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
				letter-spacing: 1px;
			}
		}
		
		.empty-cart {
			display: flex;
			flex-direction: column;
			align-items: center;
			position: relative;
			height: 100vh;
			
			image {
				width: 240rpx;
				height: 240rpx;
				margin-bottom: 30rpx;
			}
			
			text {
				font-size: 28rpx;
				color: #9E9E9E;
				margin-bottom: 40rpx;
			}
			
			.go-shopping {
				width: 240rpx;
				height: 80rpx;
				line-height: 80rpx;
				text-align: center;
				background: linear-gradient(135deg, #2196F3, #0D47A1);
				color: #fff;
				font-size: 28rpx;
				border-radius: 40rpx;
				font-weight: bold;
				letter-spacing: 2rpx;
				box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
				position: relative;
				overflow: hidden;
				transition: transform 0.2s ease;
				
				&:active {
					transform: scale(0.96);
					box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
				}
				
				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					width: 100%;
					height: 100%;
					background: linear-gradient(to bottom, rgba(255, 255, 255, 0.1), transparent);
					opacity: 0.6;
				}
			}
		}
		
		// 海浪装饰元素
		&::after {
			content: '';
			position: fixed;
			bottom: 100rpx; // 有购物车商品时，避开底部栏
			left: 0;
			right: 0;
			height: 160rpx;
			background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
			background-size: cover;
			opacity: 0.7;
			z-index: 10;
			pointer-events: none;
		}
		
		// 空购物车状态下的海浪装饰元素
		&.empty-cart-container::after {
			bottom: env(safe-area-inset-bottom, 0); // 与屏幕底部对齐，适配底部安全区域
		}
		
		.cart-content {
			display: flex;
			flex-direction: column;
			
			.select-all {
				display: flex;
				justify-content: space-between;
				align-items: center;
				padding: 10rpx 30rpx;
				background-color: #fff;
				margin: 0 20rpx 20rpx;
				box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
				border-radius: 12rpx;
				height: 70rpx;
				box-sizing: border-box;
				position: relative;
				z-index: 5;
				
				.checkbox {
					display: flex;
					align-items: center;
					
					text {
						font-size: 28rpx;
						color: #212121;
						margin-left: 10rpx;
						font-weight: 500;
					}
				}
				
				.edit {
					font-size: 28rpx;
					color: #2196F3;
					font-weight: 500;
					padding: 8rpx 16rpx;
					background: rgba(33, 150, 243, 0.05);
					border-radius: 20rpx;
					transition: all 0.3s ease;
					
					&:active {
						background: rgba(33, 150, 243, 0.1);
					}
				}
			}
			
			.cart-list {
				flex: 1;
				width: 100%;
				margin-top: 10rpx;
				
				.cart-items {
					padding: 0 20rpx;
					
					.cart-item {
						display: flex;
						align-items: center;
						padding: 20rpx 30rpx;
						background-color: #fff;
						margin-bottom: 20rpx;
						border-radius: 12rpx;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
						transition: all 0.3s ease;
						
						&:active {
							transform: translateY(-2rpx);
							box-shadow: 0 8rpx 16rpx rgba(0, 0, 0, 0.08);
						}
						
						.checkbox {
							margin-right: 20rpx;
						}
						
						image {
							width: 160rpx;
							height: 160rpx;
							border-radius: 8rpx;
							margin-right: 20rpx;
							box-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.1);
						}
						
						.item-info {
							flex: 1;
							
							.name {
								font-size: 28rpx;
								color: #212121;
								margin-bottom: 10rpx;
								font-weight: 500;
								display: -webkit-box;
								-webkit-box-orient: vertical;
								-webkit-line-clamp: 2;
								overflow: hidden;
								line-height: 1.4;
							}
							
							.price-quantity {
								display: flex;
								justify-content: space-between;
								align-items: center;
								
								.price {
									font-size: 32rpx;
									color: #FF9800;
									font-weight: bold;
								}
								
								.quantity-control {
									display: flex;
									align-items: center;
									border-radius: 30rpx;
									overflow: hidden;
									background: #f5f6fa;
									padding: 4rpx;
									box-shadow: 0 2rpx 6rpx rgba(0, 0, 0, 0.05);
									
									text {
										width: 50rpx;
										height: 50rpx;
										line-height: 50rpx;
										text-align: center;
										background-color: #fff;
										border-radius: 50%;
										box-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
										transition: all 0.2s ease;
										
										&:active {
											transform: scale(0.9);
										}
										
										&.minus {
											color: #9E9E9E;
										}
										
										&.plus {
											color: #2196F3;
											font-weight: bold;
										}
									}
									
									input {
										width: 60rpx;
										height: 50rpx;
										line-height: 50rpx;
										text-align: center;
										background: transparent;
										border: none;
										font-size: 28rpx;
										color: #212121;
										font-weight: 500;
									}
								}
							}
						}
						
						.uni-icons {
							margin-left: 20rpx;
							width: 60rpx;
							height: 60rpx;
							display: flex;
							align-items: center;
							justify-content: center;
							background: rgba(255, 82, 82, 0.05);
							border-radius: 50%;
							transition: all 0.3s ease;
							
							&:active {
								background: rgba(255, 82, 82, 0.1);
								transform: scale(0.9);
							}
						}
					}
				}
			}
		}
		
		.bottom-bar {
			position: fixed;
			left: 0;
			right: 0;
			bottom: 0;
			height: 100rpx;
			background-color: #fff;
			display: flex;
			align-items: center;
			padding: 0 30rpx;
			box-shadow: 0 -4rpx 10rpx rgba(0, 0, 0, 0.05);
			padding-bottom: env(safe-area-inset-bottom); /* 适配底部安全区域 */
			z-index: 20; // 确保底部栏在海浪上方
			
			.total-section {
				flex: 1;
				
				.total-text {
					font-size: 28rpx;
					color: #616161;
				}
				
				.total-amount {
					font-size: 36rpx;
					color: #FF9800;
					font-weight: bold;
					text-shadow: 0 1px 1px rgba(255, 152, 0, 0.2);
				}
			}
			
			.checkout-btn {
				width: 240rpx;
				height: 80rpx;
				line-height: 80rpx;
				text-align: center;
				background: linear-gradient(135deg, #2196F3, #0D47A1);
				color: #fff;
				font-size: 28rpx;
				border-radius: 40rpx;
				font-weight: bold;
				letter-spacing: 2rpx;
				box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
				position: relative;
				overflow: hidden;
				transition: transform 0.2s ease;
				
				&:active {
					transform: scale(0.96);
					box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
				}
				
				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					width: 100%;
					height: 100%;
					background: linear-gradient(to bottom, rgba(255, 255, 255, 0.1), transparent);
					opacity: 0.6;
				}
				
				&[disabled] {
					opacity: 0.6;
					background: linear-gradient(135deg, #90CAF9, #42A5F5);
				}
			}
		}
	}
</style> 