<template>
	<view class="checkout-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">确认订单</text>
		</view>

		<!-- 收货地址 -->
		<view class="address-section" @tap="selectAddress">
			<view class="address-icon">
				<uni-icons type="location" size="22" color="#2196F3"></uni-icons>
			</view>
			<view class="address-content" v-if="address">
				<view class="user-info">
					<text class="name">{{ address.name }}</text>
					<text class="phone">{{ address.phone }}</text>
				</view>
				<view class="address-text">{{ address.province }}{{ address.city }}{{ address.district }}{{ address.detail }}</view>
			</view>
			<view class="no-address" v-else>
				<text>请选择收货地址</text>
				<text class="add-address">添加收货地址</text>
			</view>
			<view class="arrow-right">
				<uni-icons type="right" size="18" color="#2196F3"></uni-icons>
			</view>
		</view>

		<!-- 商品列表 -->
		<view class="goods-list">
			<view class="section-title">
				<text>商品清单</text>
			</view>
			<view class="goods-item" v-for="(item, index) in selectedItems" :key="index">
				<image :src="item.image" mode="aspectFill"></image>
				<view class="item-info">
					<text class="name">{{ item.name }}</text>
					<view class="price-quantity">
						<text class="price">¥{{ item.price }}</text>
						<view class="quantity-control">
							<view class="quantity-btn minus" @tap="decreaseQuantity(index)">
								<text>-</text>
							</view>
							<text class="quantity">{{ item.quantity }}</text>
							<view class="quantity-btn plus" @tap="increaseQuantity(index)">
								<text>+</text>
							</view>
						</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 订单信息 -->
		<view class="order-info">
			<view class="section-title">
				<text>订单信息</text>
			</view>
			<view class="info-item">
				<text>商品总价</text>
				<text class="price">¥{{ totalPrice.toFixed(2) }}</text>
			</view>
			<view class="info-item">
				<text>运费</text>
				<text class="price">¥{{ shipping.toFixed(2) }}</text>
			</view>
			<view class="info-item total">
				<text>实付款</text>
				<text class="price">¥{{ (totalPrice + shipping).toFixed(2) }}</text>
			</view>
		</view>

		<!-- 备注 -->
		<view class="remark-section">
			<view class="section-title">
				<text>备注信息</text>
			</view>
			<view class="remark-input">
				<input type="text" v-model="remark" placeholder="选填，请填写备注信息" placeholder-style="color: #9E9E9E;" />
			</view>
		</view>

		<!-- 底部支付栏 -->
		<view class="bottom-bar">
			<view class="total-section">
				<text class="label">实付款：</text>
				<text class="amount">¥{{ (totalPrice + shipping).toFixed(2) }}</text>
			</view>
			<button class="pay-btn" :disabled="!address" @tap="submitOrder">
				提交订单
			</button>
		</view>
	</view>
</template>

<script>
	// import { getCartItems, createOrder } from '@/static/mock/cart.js'
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				selectedItems: [],
				address: null,
				shipping: 0,
				remark: '',
				isLoadingAddress: true
			}
		},
		computed: {
			totalPrice() {
				return this.selectedItems.reduce((total, item) => total + item.price * item.quantity, 0)
			}
		},
		onLoad(options) {
			console.log('===== 结算页面初始化 =====');
			console.log('页面参数:', options);
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 从页面参数中获取商品数据
			if (options.items) {
				try {
					this.selectedItems = JSON.parse(decodeURIComponent(options.items));
					console.log('解析商品数据:', this.selectedItems);
				} catch (e) {
					console.error('解析商品数据失败:', e);
				}
			}
			
			// 如果没有从商品详情页接收到数据，则从购物车获取
			if (this.selectedItems.length === 0) {
				// 使用真实API替换模拟数据
				api.cart.getCartItems().then(res => {
					if (res.code === 200) {
						this.selectedItems = res.data.items.filter(item => item.selected);
					console.log('从购物车获取商品:', this.selectedItems);
				}
				}).catch(err => {
					console.error('获取购物车数据失败:', err);
				});
			}
			
			// 加载默认地址
			this.loadDefaultAddress();
		},
		onShow() {
			// 页面显示时检查是否需要刷新地址（从地址列表页返回时）
			// 使用全局事件作为备用方案
			uni.$on('selectedAddress', this.onAddressSelected);
		},
		onHide() {
			// 移除事件监听
			uni.$off('selectedAddress', this.onAddressSelected);
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 加载默认地址
			async loadDefaultAddress() {
				console.log('加载默认地址...');
				this.isLoadingAddress = true;
				
				try {
					const response = await api.address.getDefaultAddress();
					console.log('默认地址API响应:', response);
					
					if (response.code === 200 && response.data) {
						this.address = response.data;
						console.log('默认地址加载成功:', this.address);
					} else {
						console.warn('没有默认地址:', response.message);
						// 如果没有默认地址，尝试获取地址列表中的第一个
						this.loadFirstAddress();
					}
				} catch (error) {
					console.error('获取默认地址失败:', error);
					this.handleAddressLoadError();
				} finally {
					this.isLoadingAddress = false;
				}
			},
			
			// 加载第一个地址作为默认地址
			async loadFirstAddress() {
				try {
					const response = await api.address.getAddressList();
					console.log('地址列表API响应:', response);
					
					if (response.code === 200 && response.data && response.data.length > 0) {
						this.address = response.data[0];
						console.log('使用第一个地址作为默认地址:', this.address);
					} else {
						console.log('用户暂无地址');
					}
				} catch (error) {
					console.error('获取地址列表失败:', error);
					this.handleAddressLoadError();
				}
			},
			
			// 处理地址加载失败
			handleAddressLoadError() {
				console.log('地址API调用失败，请检查网络或联系管理员');
				uni.showToast({
					title: '获取地址失败，请稍后重试',
					icon: 'none',
					duration: 3000
				});
			},
			
			// 选择地址
			selectAddress() {
				console.log('选择收货地址');
				
				uni.navigateTo({
					url: '/pages/mall/address-list?selectMode=true' + (this.address ? '&selectedId=' + this.address.id : ''),
					events: {
						// 监听地址选择事件
						selectedAddress: this.onAddressSelected
					}
				});
			},
			
			// 地址选择回调
			onAddressSelected(address) {
				console.log('用户选择地址:', address);
				this.address = address;
				
				uni.showToast({
					title: '地址已更新',
					icon: 'success',
					duration: 1000
				});
			},
			
			// 提交订单
			async submitOrder() {
				console.log('提交订单');
				
				if (!this.address) {
					uni.showToast({
						title: '请选择收货地址',
						icon: 'none'
					});
					return;
				}
				
				if (this.selectedItems.length === 0) {
					uni.showToast({
						title: '没有可结算的商品',
						icon: 'none'
					});
					return;
				}
				
				try {
					// 显示加载提示
					uni.showLoading({
						title: '正在提交订单...'
					});
					
					// 确保使用完整的地址信息
					const addressInfo = {
						id: this.address.id,
						name: this.address.name,
						phone: this.address.phone,
						province: this.address.province,
						city: this.address.city,
						district: this.address.district,
						detail: this.address.detail,
						is_default: this.address.is_default || 0
					};
					
					console.log('地址信息检查:', JSON.stringify(addressInfo));
					
					// 调用真实的订单创建API
					const orderData = {
						address: addressInfo,
						items: this.selectedItems,
						remark: this.remark,
						totalAmount: this.totalPrice,
						shippingAmount: this.shipping
					};
					
					console.log('提交订单数据:', orderData);
					
					const response = await api.order.createOrder(orderData);
					console.log('创建订单响应:', response);
					
					uni.hideLoading();
					
					if (response.code === 200) {
						// 订单创建成功，跳转到支付页面或订单详情页
						uni.showToast({
							title: '订单提交成功',
							icon: 'success'
						});
						
						setTimeout(() => {
						uni.redirectTo({
							url: `/pages/mall/order?id=${response.data.orderNo || response.data.id}`
							});
						}, 1500);
					} else {
						uni.showToast({
							title: response.message || '订单提交失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('提交订单失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '提交失败，请稍后重试',
						icon: 'none'
					});
				}
			},
			decreaseQuantity(index) {
				if (this.selectedItems[index].quantity > 1) {
					this.selectedItems[index].quantity--;
					// 检查是否需要更新库存
					this.checkStock(index);
				} else {
					// 数量为1时，提示是否删除
					uni.showModal({
						title: '提示',
						content: '是否要移除该商品？',
						success: (res) => {
							if (res.confirm) {
								this.selectedItems.splice(index, 1);
								if (this.selectedItems.length === 0) {
									// 如果没有商品了，返回购物车页面
									uni.showToast({
										title: '没有可结算的商品',
										icon: 'none'
									});
									setTimeout(() => {
										uni.navigateBack();
									}, 1500);
								}
							}
						}
					});
				}
			},
			increaseQuantity(index) {
				// 最大购买数量限制
				const maxQuantity = 99;
				if (this.selectedItems[index].quantity < maxQuantity) {
					this.selectedItems[index].quantity++;
					// 检查是否有足够库存
					this.checkStock(index);
				} else {
					uni.showToast({
						title: '已达最大购买数量',
						icon: 'none'
					});
				}
			},
			// 检查商品库存
			checkStock(index) {
				const item = this.selectedItems[index];
				// 这里应该调用API检查库存
				// 简化处理：假设最大库存为100
				const maxStock = 100;
				if (item.quantity > maxStock) {
					item.quantity = maxStock;
					uni.showToast({
						title: '库存不足',
						icon: 'none'
					});
				}
			}
		}
	}
</script>

<style lang="scss">
	.checkout-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		padding-top: calc(var(--status-bar-height) + 88rpx);
		padding-bottom: 120rpx;
		box-sizing: border-box;
	}

	.header {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		z-index: 100;
		height: 88rpx;
		background: linear-gradient(135deg, #2196F3, #1976D2);
		display: flex;
		align-items: center;
		padding: 0 30rpx;
		box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.2);

	.back-btn {
		width: 60rpx;
		height: 60rpx;
		display: flex;
		align-items: center;
		justify-content: center;
			background: rgba(255, 255, 255, 0.2);
			border-radius: 50%;
			margin-right: 10rpx;
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.92);
				background: rgba(255, 255, 255, 0.3);
			}
	}

	.title {
		flex: 1;
		text-align: center;
		font-size: 32rpx;
			font-weight: bold;
			color: #fff;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
			letter-spacing: 1px;
		}
	}

	.section-title {
		font-size: 30rpx;
		font-weight: bold;
		color: #212121;
		margin-bottom: 20rpx;
		position: relative;
		padding-left: 20rpx;

		&::before {
			content: '';
			position: absolute;
			left: 0;
			top: 50%;
			transform: translateY(-50%);
			width: 6rpx;
			height: 24rpx;
			background: linear-gradient(to bottom, #2196F3, #1976D2);
			border-radius: 3rpx;
		}
	}

	.address-section {
		background: #fff;
		padding: 30rpx;
		margin: 20rpx;
		display: flex;
		align-items: center;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		position: relative;
		
		&::after {
			content: '';
			position: absolute;
			left: 0;
			right: 0;
			bottom: 0;
			height: 10rpx;
			background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
			background-size: cover;
			opacity: 0.6;
			border-radius: 0 0 12rpx 12rpx;
		}
		
		.address-icon {
			margin-right: 20rpx;
			background: rgba(33, 150, 243, 0.1);
			width: 60rpx;
			height: 60rpx;
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
		}
	}

	.address-content {
		flex: 1;
		margin-right: 20rpx;
		
		.user-info {
			margin-bottom: 10rpx;
			
			.name {
				font-size: 32rpx;
				color: #212121;
				margin-right: 20rpx;
				font-weight: 500;
			}
			
			.phone {
				font-size: 28rpx;
				color: #616161;
			}
		}
		
		.address-text {
			font-size: 28rpx;
			color: #616161;
			line-height: 1.5;
		}
	}
	
	.no-address {
		flex: 1;
		font-size: 28rpx;
		color: #9E9E9E;
		display: flex;
		flex-direction: column;
		
		.add-address {
			color: #2196F3;
			margin-top: 10rpx;
			font-size: 26rpx;
		}
	}
	
	.arrow-right {
		width: 40rpx;
		height: 40rpx;
		display: flex;
		align-items: center;
		justify-content: center;
	}

	.goods-list {
		margin: 20rpx;
		background-color: #fff;
		padding: 30rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		
		.goods-item {
			display: flex;
			padding: 20rpx 0;
			border-bottom: 1rpx solid #f0f0f0;
			
			&:last-child {
				border-bottom: none;
				padding-bottom: 0;
			}
			
			&:first-child {
				padding-top: 0;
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
				display: flex;
				flex-direction: column;
				justify-content: space-between;
				
				.name {
					font-size: 28rpx;
					color: #212121;
					line-height: 1.4;
					margin-bottom: 10rpx;
					display: -webkit-box;
					-webkit-line-clamp: 2;
					-webkit-box-orient: vertical;
					overflow: hidden;
					text-overflow: ellipsis;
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
						
						.quantity-btn {
							width: 50rpx;
							height: 50rpx;
							display: flex;
							align-items: center;
							justify-content: center;
							font-size: 28rpx;
							background-color: #fff;
							border-radius: 50%;
							box-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
							transition: all 0.2s ease;
							
							&:active {
								transform: scale(0.9);
							}
							
							text {
								line-height: 1;
							}
						}
						
						.quantity-btn.minus {
							color: #9E9E9E;
						}
						
						.quantity-btn.plus {
							color: #2196F3;
							font-weight: bold;
					}
					
					.quantity {
							min-width: 60rpx;
							text-align: center;
						font-size: 28rpx;
							color: #212121;
							margin: 0 10rpx;
							font-weight: 500;
						}
					}
				}
			}
		}
	}
	
	.order-info {
		margin: 20rpx;
		background-color: #fff;
		padding: 30rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		
		.info-item {
			display: flex;
			justify-content: space-between;
			align-items: center;
			margin-bottom: 20rpx;
			
			text {
				font-size: 28rpx;
				color: #616161;
			}
			
			.price {
				color: #212121;
				font-weight: 500;
			}
			
			&.total {
				margin-top: 20rpx;
				padding-top: 20rpx;
				border-top: 1rpx solid #f0f0f0;
				
				text {
					font-size: 32rpx;
					font-weight: bold;
					color: #212121;
				}
				
				.price {
					color: #FF9800;
					font-size: 36rpx;
				}
			}
		}
	}
	
	.remark-section {
		margin: 20rpx;
		background-color: #fff;
		padding: 30rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		
		.remark-input {
			background-color: #f5f6fa;
			border-radius: 8rpx;
			padding: 20rpx;
			margin-top: 10rpx;
		
		input {
				width: 100%;
			height: 60rpx;
			font-size: 28rpx;
				color: #212121;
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
		
		.total-section {
			flex: 1;
			
			.label {
				font-size: 28rpx;
				color: #616161;
			}
			
			.amount {
				font-size: 36rpx;
				color: #FF9800;
				font-weight: bold;
				text-shadow: 0 1px 1px rgba(255, 152, 0, 0.2);
			}
		}
		
		.pay-btn {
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
	
	/* 添加动画效果 */
	@keyframes fadeIn {
		from { opacity: 0; transform: translateY(10rpx); }
		to { opacity: 1; transform: translateY(0); }
	}
</style> 