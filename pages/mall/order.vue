<template>
	<view class="order-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">订单详情</text>
		</view>

		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>

		<!-- 订单内容 -->
		<view v-else>
		<!-- 订单状态 -->
		<view class="status-section">
			<view class="status-content">
				<text class="status-text">{{ statusText }}</text>
				<text class="status-desc">{{ statusDesc }}</text>
			</view>
			<view class="status-wave"></view>
		</view>

		<!-- 收货地址 -->
			<view class="address-section" v-if="orderData.address">
			<view class="address-icon">
				<uni-icons type="location" size="22" color="#2196F3"></uni-icons>
			</view>
			<view class="address-content">
				<view class="user-info">
					<text class="name">{{ orderData.address.name }}</text>
					<text class="phone">{{ orderData.address.phone }}</text>
				</view>
				<view class="address-text">
					{{ orderData.address.province }}{{ orderData.address.city }}{{ orderData.address.district }}{{ orderData.address.detail }}
				</view>
			</view>
		</view>

		<!-- 商品列表 -->
		<view class="goods-list">
			<view class="section-title">
				<text>商品清单</text>
			</view>
			<view class="goods-item" v-for="(item, index) in orderData.items" :key="index">
					<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
				<view class="item-info">
					<text class="name">{{ item.name }}</text>
					<view class="price-quantity">
						<text class="price">¥{{ item.price }}</text>
						<text class="quantity">x{{ item.quantity }}</text>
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
				<text>订单编号</text>
					<text class="value">{{ orderData.order_no || orderData.id }}</text>
			</view>
			<view class="info-item">
				<text>创建时间</text>
					<text class="value">{{ formatDate(orderData.create_time || orderData.createTime) }}</text>
			</view>
			<view class="info-item">
				<text>商品总价</text>
					<text class="price">¥{{ (orderData.total_amount !== undefined ? orderData.total_amount : (orderData.total || 0)).toFixed(2) }}</text>
			</view>
			<view class="info-item">
				<text>运费</text>
					<text class="price">¥{{ ((orderData.freight_amount !== undefined ? orderData.freight_amount : shipping) || 0).toFixed(2) }}</text>
			</view>
			<view class="info-item total">
				<text>实付款</text>
					<text class="price">¥{{ (orderData.pay_amount !== undefined ? orderData.pay_amount : ((orderData.total || 0) + (shipping || 0))).toFixed(2) }}</text>
			</view>
		</view>

		<!-- 底部按钮 -->
			<view class="bottom-bar" v-if="orderData.status === 'pending' || orderData.status === 0">
			<button class="cancel-btn" @tap="cancelOrder">取消订单</button>
			<button class="pay-btn" @tap="payOrder">立即支付</button>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				orderId: '',
				isLoading: true,
				orderData: {
					id: '',
					order_no: '',
					items: [],
					total: 0,
					total_amount: 0,
					pay_amount: 0,
					freight_amount: 0,
					status: 'pending',
					create_time: '',
					createTime: '',
					address: null
				},
				shipping: 0,
				baseURL: 'https://api.zwolno.icu'
			}
		},
		computed: {
			statusText() {
				const status = this.orderData.status;
				const statusMap = {
					'pending': '待付款',
					'paid': '待发货',
					'shipped': '待收货',
					'completed': '已完成',
					'cancelled': '已取消',
					0: '待付款',
					1: '待发货',
					2: '待收货',
					3: '已完成',
					4: '已取消'
				}
				return statusMap[status] || '未知状态'
			},
			statusDesc() {
				const status = this.orderData.status;
				const descMap = {
					'pending': '请尽快完成支付',
					'paid': '商家正在处理您的订单',
					'shipped': '商品正在配送中',
					'completed': '交易已完成',
					'cancelled': '订单已取消',
					0: '请尽快完成支付',
					1: '商家正在处理您的订单',
					2: '商品正在配送中',
					3: '交易已完成',
					4: '订单已取消'
				}
				return descMap[status] || ''
			}
		},
		onLoad(options) {
			console.log('===== 订单详情页面初始化 =====');
			console.log('页面参数:', options);
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 获取订单ID，支持多种参数名
			const orderId = options.id || options.orderId || options.orderNo || options.order_no;
			
			if (orderId) {
				this.orderId = orderId;
				console.log('接收到的订单标识符:', this.orderId);
				console.log('订单标识符类型:', typeof this.orderId);
				this.loadOrderData();
			} else {
				console.error('未提供订单标识符，页面参数:', options);
				uni.showToast({
					title: '订单信息错误',
					icon: 'none'
				});
				setTimeout(() => {
					uni.navigateBack();
				}, 1500);
			}
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 加载订单数据
			async loadOrderData() {
				console.log('开始加载订单数据...');
				console.log('请求订单标识符:', this.orderId);
				console.log('请求API: /api/manage/order/' + this.orderId);
				this.isLoading = true;
				
				try {
					// 调用订单详情API
					const response = await api.order.getOrderDetail(this.orderId);
					console.log('订单详情API响应:', response);
					console.log('响应状态码:', response?.code);
					console.log('响应数据:', response?.data);
					
					if (response.code === 200 && response.data) {
						// 处理返回的数据，确保所有必要字段都有默认值
						this.orderData = {
							id: response.data.id || '',
							order_no: response.data.orderNo || response.data.order_no || '',
							items: response.data.items || [],
							total_amount: parseFloat(response.data.totalAmount || response.data.total_amount) || 0,
							total: parseFloat(response.data.total) || 0,
							pay_amount: parseFloat(response.data.payAmount || response.data.pay_amount) || 0,
							freight_amount: parseFloat(response.data.freightAmount || response.data.freight_amount) || 0,
							status: response.data.status !== undefined ? response.data.status : 'pending',
							create_time: response.data.createTime || response.data.create_time || '',
							address: null,
							address_id: response.data.addressId || response.data.address_id,
							receiver_name: response.data.receiverName || response.data.receiver_name || '',
							receiver_phone: response.data.receiverPhone || response.data.receiver_phone || '',
							receiver_province: response.data.receiverProvince || response.data.receiver_province || '',
							receiver_city: response.data.receiverCity || response.data.receiver_city || '',
							receiver_district: response.data.receiverDistrict || response.data.receiver_district || '',
							receiver_address: response.data.receiverAddress || response.data.receiver_address || ''
						};
						
						console.log('订单数据处理完成:', this.orderData);
						
						// 如果API返回了地址信息，直接使用
						if (response.data.address) {
							this.orderData.address = response.data.address;
							console.log('使用API返回的地址信息:', this.orderData.address);
						} 
						// 如果没有返回地址但有收货人信息，构建地址对象
						else if (this.orderData.receiver_name) {
							this.useOrderDeliveryInfo();
						}
						// 如果有地址ID，尝试获取地址详情
						else if (this.orderData.address_id) {
							await this.loadAddressData(this.orderData.address_id);
						} 
						// 如果都没有，尝试获取默认地址
						else if (!this.orderData.address) {
							await this.loadDefaultAddress();
						}
						
						// 处理运费
						this.shipping = this.orderData.freight_amount || 0;
						
					} else {
						console.warn('订单详情响应异常:', response);
						console.warn('响应错误信息:', response?.msg || response?.message);
						this.handleOrderError(response?.msg || response?.message || '获取订单详情失败');
					}
				} catch (error) {
					console.error('获取订单详情失败:', error);
					console.error('错误详情:', error.message || error);
					this.handleOrderError('网络请求失败: ' + (error.message || error));
				} finally {
					this.isLoading = false;
				}
			},
			
			// 加载地址数据
			async loadAddressData(addressId) {
				console.log('开始加载地址数据, ID:', addressId);
				
				try {
					const response = await api.address.getAddressDetail(addressId);
					console.log('地址详情API响应:', response);
					
					if (response.code === 200 && response.data) {
						this.orderData.address = response.data;
						console.log('地址数据处理完成:', this.orderData.address);
					} else {
						console.warn('地址详情响应异常:', response);
						// 如果获取地址失败，使用订单中的收货信息
						this.useOrderDeliveryInfo();
					}
				} catch (error) {
					console.error('获取地址详情失败:', error);
					this.useOrderDeliveryInfo();
				}
			},
			
			// 加载默认地址
			async loadDefaultAddress() {
				console.log('开始加载默认地址...');
				
				try {
					const response = await api.address.getDefaultAddress();
					console.log('默认地址API响应:', response);
					
					if (response.code === 200 && response.data) {
						this.orderData.address = response.data;
						console.log('默认地址数据处理完成:', this.orderData.address);
					} else {
						console.warn('默认地址响应异常:', response);
						this.useOrderDeliveryInfo();
					}
				} catch (error) {
					console.error('获取默认地址失败:', error);
					this.useOrderDeliveryInfo();
				}
			},
			
			// 使用订单中的收货信息作为地址信息
			useOrderDeliveryInfo() {
				console.log('使用订单收货信息作为地址');
				if (this.orderData.receiver_name) {
					this.orderData.address = {
						name: this.orderData.receiver_name,
						phone: this.orderData.receiver_phone,
						province: this.orderData.receiver_province,
						city: this.orderData.receiver_city,
						district: this.orderData.receiver_district,
						detail: this.orderData.receiver_address
					};
					console.log('订单收货信息:', this.orderData.address);
				}
			},
			
			// 处理订单加载失败
			handleOrderError(errorMessage = '订单加载失败') {
				console.log('处理订单加载失败，错误信息:', errorMessage);
				console.log('尝试订单标识符:', this.orderId);
				console.log('使用模拟订单数据作为备选方案');
				
				// 使用模拟数据
				import('@/static/mock/cart.js').then(module => {
					console.log('成功加载模拟数据模块');
					const response = module.getOrderDetail(this.orderId);
					console.log('模拟数据响应:', response);
					
					if (response.code === 200) {
						this.orderData = response.data;
						console.log('使用模拟订单数据:', this.orderData);
						uni.showToast({
							title: '使用离线数据',
							icon: 'none'
						});
					} else {
						console.warn('模拟数据中也未找到订单:', this.orderId);
						uni.showToast({
							title: `订单不存在 (${this.orderId})`,
							icon: 'none'
						});
						setTimeout(() => {
							uni.navigateBack();
						}, 2000);
					}
				}).catch(e => {
					console.error('加载模拟数据失败:', e);
					uni.showToast({
						title: errorMessage || '订单不存在',
						icon: 'none'
					});
					setTimeout(() => {
						uni.navigateBack();
					}, 2000);
				});
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) return '/static/default-product.png';
				if (image.startsWith('http')) return image;
				if (image.startsWith('/static')) return image;
				return `${this.baseURL}${image}`;
			},
			
			// 格式化日期
			formatDate(dateStr) {
				if (!dateStr) return '';
				const date = new Date(dateStr);
				return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')} ${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
			},
			
			// 取消订单
			async cancelOrder() {
				console.log('取消订单:', this.orderId);
				
				uni.showModal({
					title: '提示',
					content: '确定要取消这个订单吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({
									title: '处理中...'
								});
								
								// 调用取消订单API
								const response = await api.order.cancelOrder(this.orderId);
								console.log('取消订单API响应:', response);
								
								uni.hideLoading();
								
							if (response.code === 200) {
									// 更新订单状态
									if (response.data && response.data.status !== undefined) {
										this.orderData.status = response.data.status;
									} else {
										this.orderData.status = 4; // 已取消状态
									}
									
								uni.showToast({
									title: '订单已取消',
									icon: 'success'
									});
								} else {
									uni.showToast({
										title: response.message || '取消失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('取消订单失败:', error);
								uni.hideLoading();
								uni.showToast({
									title: '取消失败，请稍后重试',
									icon: 'none'
								});
							}
						}
					}
				});
			},
			
			// 支付订单
			async payOrder() {
				console.log('支付订单:', this.orderId);
				
				try {
				// 模拟支付过程
				uni.showLoading({
					title: '正在支付...'
					});
					
					// 调用支付API
					const response = await api.order.payOrder(this.orderId, 'wechat');
					console.log('支付订单API响应:', response);
				
				setTimeout(() => {
						uni.hideLoading();
					
					if (response.code === 200) {
							// 更新订单状态
							if (response.data && response.data.status !== undefined) {
								this.orderData.status = response.data.status;
							} else {
								this.orderData.status = 1; // 已支付状态
							}
							
						uni.showToast({
							title: '支付成功',
							icon: 'success'
							});
						} else {
							uni.showToast({
								title: response.message || '支付失败',
								icon: 'none'
							});
					}
					}, 1500);
					
				} catch (error) {
					console.error('支付失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '支付失败，请稍后重试',
						icon: 'none'
					});
				}
			}
		}
	}
</script>

<style lang="scss">
	.order-container {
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
		height: 88rpx;
		background: linear-gradient(135deg, #2196F3, #1976D2);
		display: flex;
		align-items: center;
		padding: 0 30rpx;
		z-index: 100;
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

	.status-section {
		background: linear-gradient(135deg, #2196F3, #0D47A1);
		padding: 40rpx 30rpx 60rpx;
		margin-bottom: 20rpx;
		position: relative;
		overflow: hidden;
		
		.status-wave {
			position: absolute;
			bottom: 0;
			left: 0;
			right: 0;
			height: 20rpx;
			background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
			background-size: cover;
		}
	}

	.status-content {
		color: #fff;
		position: relative;
		z-index: 1;
	}

	.status-text {
		font-size: 36rpx;
		font-weight: bold;
		margin-bottom: 10rpx;
		display: block;
		text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
		letter-spacing: 1px;
	}

	.status-desc {
		font-size: 28rpx;
		opacity: 0.9;
	}

	.address-section {
		background: #fff;
		padding: 30rpx;
		margin: 20rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
		display: flex;
		align-items: flex-start;
		
		.address-icon {
			margin-right: 20rpx;
			background: rgba(33, 150, 243, 0.1);
			width: 60rpx;
			height: 60rpx;
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			flex-shrink: 0;
		}
	}

	.user-info {
		display: flex;
		align-items: center;
		margin-bottom: 10rpx;
	}

	.name {
		font-size: 32rpx;
		font-weight: 500;
		color: #212121;
		margin-right: 20rpx;
	}

	.phone {
		font-size: 28rpx;
		color: #616161;
	}

	.address-text {
		font-size: 28rpx;
		color: #616161;
		line-height: 1.5;
	}

	.goods-list {
		background: #fff;
		padding: 30rpx;
		margin: 20rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
	}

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
	}

	.goods-item image {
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
	}

	.item-info .name {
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
	}

	.price {
		font-size: 32rpx;
		color: #FF9800;
		font-weight: bold;
	}

	.quantity {
		font-size: 26rpx;
		color: #9E9E9E;
		background: rgba(0, 0, 0, 0.03);
		padding: 4rpx 16rpx;
		border-radius: 20rpx;
	}

	.order-info {
		background: #fff;
		padding: 30rpx;
		margin: 20rpx;
		border-radius: 12rpx;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
	}

	.info-item {
		display: flex;
		justify-content: space-between;
		align-items: center;
		margin-bottom: 20rpx;
		font-size: 28rpx;
	}

	.info-item text {
		color: #616161;
	}

	.info-item .value {
		color: #212121;
		font-weight: 500;
	}

	.info-item .price {
		color: #FF9800;
		font-weight: bold;
	}

	.info-item.total {
		margin-top: 30rpx;
		padding-top: 20rpx;
		border-top: 1rpx solid #f0f0f0;
	}

	.info-item.total text:first-child {
		font-size: 32rpx;
		color: #212121;
		font-weight: bold;
	}

	.info-item.total .price {
		font-size: 36rpx;
	}

	.bottom-bar {
		position: fixed;
		left: 0;
		right: 0;
		bottom: 0;
		height: 100rpx;
		background: #fff;
		display: flex;
		align-items: center;
		padding: 0 30rpx;
		box-shadow: 0 -4rpx 10rpx rgba(0, 0, 0, 0.05);
		padding-bottom: env(safe-area-inset-bottom);
	}

	.bottom-bar button {
		height: 80rpx;
		line-height: 80rpx;
		padding: 0 40rpx;
		font-size: 28rpx;
		border-radius: 40rpx;
		margin: 0;
		font-weight: bold;
		letter-spacing: 1px;
		transition: all 0.3s ease;
		
		&:active {
			transform: scale(0.96);
		}
	}

	.bottom-bar .cancel-btn {
		color: #616161;
		background: #f5f6fa;
		border: 1rpx solid #e0e0e0;
		margin-right: 20rpx;
		
		&:active {
			background: #e0e0e0;
		}
	}

	.bottom-bar .pay-btn {
		flex: 1;
		color: #fff;
		background: linear-gradient(135deg, #2196F3, #0D47A1);
		box-shadow: 0 4rpx 12rpx rgba(33, 150, 243, 0.3);
		position: relative;
		overflow: hidden;
		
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
		
		&:active {
			box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
		}
	}

	.loading-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		height: 60vh;
		
		.loading-spinner {
			width: 60rpx;
			height: 60rpx;
			border: 6rpx solid #f3f3f3;
			border-top: 6rpx solid #2196F3;
			border-radius: 50%;
			animation: spin 1s linear infinite;
		}
		
		.loading-text {
			margin-top: 20rpx;
			color: #616161;
			font-size: 28rpx;
		}
	}

	@keyframes spin {
		0% { transform: rotate(0deg); }
		100% { transform: rotate(360deg); }
	}
</style> 