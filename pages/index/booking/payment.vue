<template>
	<view class="payment-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>
			
			<view class="title-box">
				<text class="title">订单支付</text>
				<text class="subtitle">完成支付后即可获得门票</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载订单信息...</text>
		</view>
		
		<!-- 错误提示 -->
		<view class="error-container" v-else-if="hasError">
			<uni-icons type="error" size="50" color="#F44336"></uni-icons>
			<text class="error-text">{{ errorMsg }}</text>
			<button class="retry-btn" @tap="loadOrderInfo">重新加载</button>
		</view>
		
		<!-- 支付内容 -->
		<view class="payment-content" v-else>
			<!-- 订单信息卡片 -->
			<view class="order-card">
				<view class="order-header">
					<text class="order-title">订单信息</text>
					<text class="order-no">订单号：{{ orderNo }}</text>
				</view>
				
				<view class="order-body">
					<view class="order-info-item">
						<text class="label">订单金额</text>
						<view class="price">
							<text class="currency">¥</text>
							<text class="amount">{{ formatPrice(totalPrice) }}</text>
						</view>
					</view>
					
					<view class="order-info-item">
						<text class="label">支付状态</text>
						<text class="status" :class="statusClass">{{ statusText }}</text>
					</view>
					
					<view class="order-info-item" v-if="orderInfo && orderInfo.ticketName">
						<text class="label">票种名称</text>
						<text class="value">{{ orderInfo.ticketName }}</text>
					</view>
					
					<view class="order-info-item" v-if="orderInfo && orderInfo.quantity">
						<text class="label">购票数量</text>
						<text class="value">{{ orderInfo.quantity }}张</text>
					</view>
					
					<view class="order-info-item" v-if="orderInfo && orderInfo.visitDate">
						<text class="label">参观日期</text>
						<text class="value">{{ formatDate(orderInfo.visitDate) }}</text>
					</view>
					
					<view class="order-info-item" v-if="orderInfo && orderInfo.visitorName">
						<text class="label">游客姓名</text>
						<text class="value">{{ orderInfo.visitorName }}</text>
					</view>
					
					<view class="order-info-item" v-if="countdown > 0">
						<text class="label">支付倒计时</text>
						<text class="countdown">{{ formatTime(countdown) }}</text>
					</view>
				</view>
			</view>
			
			<!-- 支付方式选择 -->
			<view class="payment-methods">
				<view class="section-title">选择支付方式</view>
				
				<view class="method-list">
					<view class="method-item" 
						  v-for="(method, index) in paymentMethods" 
						  :key="index"
						  :class="{'active': selectedMethod === method.id}"
						  @tap="selectPaymentMethod(method.id)">
						<view class="method-icon">
							<image :src="method.icon" class="payment-icon" mode="aspectFit"></image>
						</view>
						<view class="method-info">
							<text class="method-name">{{ method.name }}</text>
							<text class="method-desc">{{ method.desc }}</text>
						</view>
						<view class="method-check">
							<view class="check-circle" :class="{'checked': selectedMethod === method.id}"></view>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 支付按钮 -->
			<view class="payment-action">
				<button class="pay-btn" 
						:disabled="!canPay || submitting" 
						@tap="submitPayment">
					{{ payButtonText }}
				</button>
				
				<view class="cancel-order" @tap="cancelOrder">
					取消订单
				</view>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	
	export default {
		data() {
			return {
				orderNo: '',
				totalPrice: 0,
				orderInfo: null,
				isLoading: true,
				hasError: false,
				errorMsg: '加载失败，请重试',
				paymentStatus: 0,  // 0-待支付 1-支付中 2-已支付 3-已取消
				countdown: 30 * 60, // 默认30分钟支付倒计时
				orderCreateTime: null, // 订单创建时间
				orderExpireTime: null, // 订单过期时间
				countdownTimer: null,
				selectedMethod: 'wxpay',
				submitting: false,
				fromTickets: false, // 是否从我的门票页面进入
				fromSuccess: false, // 是否从支付成功页面返回进入
				paymentMethods: [
					{
						id: 'wxpay',
						name: '微信支付',
						desc: '推荐使用微信支付',
						icon: '/static/pay/wpay.png'
					},
					{
						id: 'alipay',
						name: '支付宝',
						desc: '支付宝安全支付',
						icon: '/static/pay/zpay.png'
					},
					{
						id: 'unionpay',
						name: '银联支付',
						desc: '银联卡支付',
						icon: '/static/pay/upay.png'
					}
				]
			};
		},
		computed: {
			statusText() {
				const statusMap = {
					0: '待支付',
					1: '支付中',
					2: '已支付',
					3: '已取消'
				};
				return statusMap[this.paymentStatus] || '未知状态';
			},
			statusClass() {
				const classMap = {
					0: 'status-pending',
					1: 'status-processing',
					2: 'status-success',
					3: 'status-cancelled'
				};
				return classMap[this.paymentStatus] || '';
			},
			canPay() {
				// 只要订单状态为待支付且选择了支付方式就可以支付
				// 不再限制倒计时结束后无法支付
				return this.paymentStatus === 0 && this.selectedMethod;
			},
			payButtonText() {
				if(this.submitting) return '处理中...';
				return `立即支付 ¥${this.formatPrice(this.totalPrice)}`;
			}
		},
		onLoad(options) {
			console.log('支付页面加载参数:', options);
			
			if(options.orderNo) {
				this.orderNo = options.orderNo;
				
				// 设置初始价格（如果有传入）
				if(options.totalPrice) {
					this.totalPrice = parseFloat(options.totalPrice);
				}
				
				// 加载订单详细信息（会在成功后初始化倒计时）
				this.loadOrderInfo();
				
				// 检测页面来源
				this.fromTickets = options.fromTickets === 'true';
				this.fromSuccess = options.fromSuccess === 'true';
			} else {
				this.hasError = true;
				this.isLoading = false;
				this.errorMsg = '订单号不能为空';
			}
		},
		// 处理系统返回按钮
		onBackPress() {
			// 如果来自tickets页面或success页面，允许返回但跳转到我的门票页面
			if (this.fromTickets || this.fromSuccess) {
				console.log('来自tickets或success页面，跳转到我的门票页面');
				uni.reLaunch({
					url: '/pages/user/tickets',
					success: () => {
						console.log('成功跳转到我的门票页面');
					},
					fail: (err) => {
						console.error('跳转失败:', err);
						uni.switchTab({
							url: '/pages/my/my'
						});
					}
				});
				// 返回true表示阻止默认返回行为
				return true;
			}
			
			// 其他情况下，显示提示弹窗
			this.handleBackAction();
			// 返回true表示阻止默认返回行为
			return true;
		},
		onUnload() {
			// 清除倒计时
			if(this.countdownTimer) {
				clearInterval(this.countdownTimer);
			}
		},
		methods: {
			// 加载订单信息
			async loadOrderInfo() {
				this.isLoading = true;
				this.hasError = false;
				
				try {
					// 调用门票订单API获取订单详情
					const res = await api.tickets.getTicketOrderDetail(this.orderNo);
					
					if (res.code === 200 && res.data) {
						this.orderInfo = res.data;
						this.totalPrice = this.orderInfo.totalPrice || this.totalPrice;
						this.paymentStatus = this.orderInfo.status || 0;
						
						// 获取订单创建和过期时间
						this.orderCreateTime = this.orderInfo.createTime;
						this.orderExpireTime = this.orderInfo.expireTime;
						
						console.log('门票订单信息加载成功:', this.orderInfo);
						
						// 初始化倒计时，使用持久化存储
						this.initCountdown();
					} else {
						throw new Error(res.message || '获取订单信息失败');
					}
					
					this.isLoading = false;
				} catch (error) {
					console.error('加载门票订单信息失败:', error);
					this.hasError = true;
					this.errorMsg = error.message || '加载订单信息失败，请重试';
					this.isLoading = false;
				}
			},
			
			// 格式化价格
			formatPrice(price) {
				return parseFloat(price).toFixed(2);
			},
			
			// 格式化时间 mm:ss
			formatTime(seconds) {
				const mins = Math.floor(seconds / 60);
				const secs = seconds % 60;
				return `${mins.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
			},
			
			// 格式化日期 YYYY-MM-DD
			formatDate(dateStr) {
				if (!dateStr) return '';
				const date = new Date(dateStr);
				const year = date.getFullYear();
				const month = String(date.getMonth() + 1).padStart(2, '0');
				const day = String(date.getDate()).padStart(2, '0');
				return `${year}-${month}-${day}`;
			},
			
			// 开始倒计时
			startCountdown() {
				// 清除之前的定时器
				if(this.countdownTimer) {
					clearInterval(this.countdownTimer);
				}
				
				// 如果订单已过期，直接自动取消
				if(this.countdown <= 0) {
					this.autoCancel();
					return;
				}
				
				// 获取本地存储的键
				const storageKey = `order_expire_${this.orderNo}`;
				
				this.countdownTimer = setInterval(() => {
					if(this.countdown > 0) {
						this.countdown--;
						
						// 每隔一分钟更新一次存储中的计时
						if(this.countdown % 60 === 0) {
							try {
								// 存储当前计算的过期时间
								const expireTimestamp = Date.now() + (this.countdown * 1000);
								uni.setStorageSync(storageKey, expireTimestamp);
								console.log('更新倒计时存储:', this.countdown, '秒');
							} catch(e) {
								console.error('更新倒计时存储失败:', e);
							}
						}
					} else {
						// 倒计时结束，清除定时器
						clearInterval(this.countdownTimer);
						this.countdownTimer = null;
						
						// 清除本地存储
						uni.removeStorageSync(storageKey);
						
						// 自动取消订单
						this.autoCancel();
					}
				}, 1000);
			},
			
			// 选择支付方式
			selectPaymentMethod(methodId) {
				this.selectedMethod = methodId;
			},
			
			// 提交支付
			async submitPayment() {
				if(!this.canPay || this.submitting) return;
				
				this.submitting = true;
				this.paymentStatus = 1; // 支付中
				
				try {
					// 显示支付中状态
					uni.showLoading({
						title: '支付处理中...',
						mask: true
					});
					
					// 获取当前选择的支付方式
					const payMethod = this.selectedMethod;
					console.log('使用支付方式:', payMethod);
					
					// 调用门票支付API
					const result = await api.tickets.payTicketOrder(this.orderNo, payMethod);
					
					// 隐藏loading
					uni.hideLoading();
					
					if(result.code === 200) {
						this.paymentStatus = 2; // 已支付
						
						// 清除倒计时存储
						const storageKey = `order_expire_${this.orderNo}`;
						uni.removeStorageSync(storageKey);
						
						uni.showToast({
							title: '支付成功',
							icon: 'success',
							duration: 2000
						});
						
						// 将最新状态记录到本地存储，以便支付成功页面使用
						try {
							uni.setStorageSync('lastPaidOrder', {
								orderNo: this.orderNo,
								paidAt: new Date().toISOString(),
								payMethod: payMethod,
								...this.orderInfo
							});
							
							// 确保用户信息和token在支付成功后仍然保留
							const userInfo = uni.getStorageSync('userInfo');
							const token = uni.getStorageSync('token');
							if (userInfo && token) {
								console.log('保存用户会话信息，确保在页面跳转后保持登录状态');
							}
						} catch (e) {
							console.error('保存支付信息失败:', e);
						}
						
						// 跳转到支付成功页面 - 使用reLaunch清空页面栈，防止返回到支付页面
						setTimeout(() => {
							// 使用reLaunch清空整个页面栈，用户无法返回到支付页面
							uni.reLaunch({
								url: '/pages/index/booking/success?orderNo=' + this.orderNo,
								success: () => {
									console.log('成功跳转到支付成功页面，已清空页面栈');
								},
								fail: (err) => {
									console.error('跳转支付成功页面失败:', err);
									// 如果reLaunch失败，尝试redirectTo
									uni.redirectTo({
										url: '/pages/index/booking/success?orderNo=' + this.orderNo
									});
								}
							});
						}, 1500);
					} else {
						throw new Error(result.message || '支付失败');
					}
				} catch (error) {
					// 隐藏loading
					uni.hideLoading();
					console.error('支付失败:', error);
					uni.showToast({
						title: error.message || '支付失败，请重试',
						icon: 'none',
						duration: 2000
					});
					this.paymentStatus = 0; // 恢复待支付状态
				} finally {
					this.submitting = false;
				}
			},
			
			// 取消订单
			cancelOrder() {
				uni.showModal({
					title: '取消订单',
					content: '确定要取消此订单吗？取消后订单将无法恢复，且无法重新支付',
					confirmText: '确认取消',
					confirmColor: '#E74C3C',
					success: async (res) => {
						if (res.confirm) {
							this.submitting = true;
							try {
								// 调用取消订单API
								const result = await api.tickets.cancelTicketOrder(this.orderNo);
								if (result.code === 200) {
									// 清除倒计时存储
									const storageKey = `order_expire_${this.orderNo}`;
									uni.removeStorageSync(storageKey);
									
									uni.showToast({
										title: '订单已取消',
										icon: 'success',
										duration: 1500
									});
									
									// 2秒后跳转到我的门票页面
									setTimeout(() => {
										uni.navigateTo({
											url: '/pages/user/tickets'
										});
									}, 1500);
								} else {
									throw new Error(result.message || '取消订单失败');
								}
							} catch (error) {
								console.error('取消订单失败:', error);
								uni.showToast({
									title: '取消订单失败，请重试',
									icon: 'none'
								});
							} finally {
								this.submitting = false;
							}
						}
					}
				});
			},
			
			// 处理返回操作的共用方法
			handleBackAction() {
				// 如果来自tickets或success页面，直接跳转到我的门票页面
				if (this.fromTickets || this.fromSuccess) {
					console.log('从tickets或success页面来，跳转到我的门票页面');
					uni.reLaunch({
						url: '/pages/user/tickets',
						success: () => {
							console.log('成功跳转到我的门票页面');
						},
						fail: (err) => {
							console.error('跳转我的门票页面失败:', err);
							// 尝试switchTab到个人中心
							uni.switchTab({
								url: '/pages/my/my'
							});
						}
					});
					return;
				}
				
				// 其他来源显示提示
				console.log('正常预订流程，显示提示');
				uni.showModal({
					title: '提示',
					content: '订单将保留在"我的门票"中，您可以随时进入"我的门票"完成支付',
					confirmText: '确定离开',
					success: (res) => {
						if(res.confirm) {
							// 跳转到门票预订页面
							uni.reLaunch({
								url: '/pages/index/booking/booking',
								fail: () => {
									// 如果跳转失败，则跳转到首页
									uni.switchTab({
										url: '/pages/index/index'
									});
								}
							});
						}
					}
				});
			},
			
			// 返回上一页（点击左上角返回按钮）
			goBack() {
				this.handleBackAction();
			},
			
			// 初始化倒计时，使用持久化存储
			initCountdown() {
				// 如果订单已支付或已取消，不需要倒计时
				if (this.paymentStatus === 2 || this.paymentStatus === 3) {
					return;
				}
				
				// 获取本地存储中的订单过期时间戳
				const storageKey = `order_expire_${this.orderNo}`;
				const storedExpireTimestamp = uni.getStorageSync(storageKey);
				
				// 如果本地没有存储，或者订单过期时间已更新，重新计算并存储
				if (!storedExpireTimestamp && this.orderExpireTime) {
					// 将后端返回的过期时间转换为时间戳
					const expireTimestamp = new Date(this.orderExpireTime).getTime();
					
					// 存储过期时间戳
					uni.setStorageSync(storageKey, expireTimestamp);
					
					// 计算剩余时间（秒）
					this.calculateRemainingTime(expireTimestamp);
				} 
				// 使用本地存储的过期时间
				else if (storedExpireTimestamp) {
					// 计算剩余时间（秒）
					this.calculateRemainingTime(storedExpireTimestamp);
				} 
				// 都没有，使用默认30分钟
				else {
					this.countdown = 30 * 60;
					
					// 存储当前时间+30分钟作为过期时间
					const expireTimestamp = Date.now() + this.countdown * 1000;
					uni.setStorageSync(storageKey, expireTimestamp);
				}
				
				// 开始倒计时
				this.startCountdown();
			},
			
			// 计算剩余时间
			calculateRemainingTime(expireTimestamp) {
				const now = Date.now();
				const remainingMs = Math.max(0, expireTimestamp - now);
				this.countdown = Math.floor(remainingMs / 1000);
				
				console.log('订单剩余支付时间:', this.countdown, '秒');
				
				// 如果已过期，自动取消订单
				if (this.countdown <= 0) {
					this.autoCancel();
				}
			},
			
			// 自动取消过期订单
			async autoCancel() {
				console.log('订单已过期，自动取消');
				this.countdown = 0;
				
				// 如果订单状态还是待支付，则取消订单
				if (this.paymentStatus === 0) {
					try {
						// 调用取消订单API
						const result = await api.tickets.cancelTicketOrder(this.orderNo);
						if (result.code === 200) {
							this.paymentStatus = 3; // 更新状态为已取消
							
							uni.showModal({
								title: '订单已过期',
								content: '支付时间已超时，订单已自动取消',
								confirmText: '返回预订页',
								cancelText: '查看我的门票',
								success: (res) => {
									if (res.confirm) {
										// 跳转到门票预订页面
										uni.redirectTo({
											url: '/pages/index/booking/booking'
										});
									} else {
										// 跳转到我的门票页面
										uni.navigateTo({
											url: '/pages/user/tickets'
										});
									}
								}
							});
						}
					} catch (error) {
						console.error('自动取消订单失败:', error);
					}
				}
			}
		}
	}
</script>

<style lang="scss">
	// 主题色变量定义
	$primary: #1E88E5; // 湖蓝色
	$accent: #FFA000; // 金黄色
	$teal: #00ACC1; // 青绿色
	$success: #4CAF50;
	$error: #F44336;
	$warning: #FFA000;
	$text-main: #333333;
	$text-secondary: #666666;
	$text-hint: #999999;
	$bg-main: #FFFFFF;
	$bg-card: #F9FCFF;
	$border: #EEEEEE;
	
	.payment-container {
		min-height: 100vh;
		background: linear-gradient(135deg, #F9FCFF 0%, #E1F5FE 100%);
		padding-bottom: 120rpx;
		position: relative;
	}
	
	.header {
		background: linear-gradient(120deg, $primary 0%, #5AB6F9 30%, $accent 100%);
		padding: 120rpx 40rpx 80rpx;
		position: relative;
		border-bottom-left-radius: 40rpx;
		border-bottom-right-radius: 40rpx;
		box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.15);
		overflow: hidden;
		
		&::before {
			content: '';
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
			pointer-events: none;
		}
		
		&::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			right: 0;
			height: 40rpx;
			background: linear-gradient(to bottom, transparent, rgba(0, 0, 0, 0.1));
			pointer-events: none;
		}
		
		.back-btn {
			position: absolute;
			left: 30rpx;
			top: 110rpx;
			width: 64rpx;
			height: 64rpx;
			background: rgba(30, 136, 229, 0.15);
			border-radius: 50%;
			display: flex;
			align-items: center;
			justify-content: center;
			transition: all 0.3s ease;
			z-index: 10;
			backdrop-filter: blur(5px);
			-webkit-backdrop-filter: blur(5px);
			
			&:active {
				transform: scale(0.9);
				background: rgba(30, 136, 229, 0.25);
			}
		}
		
		.title-box {
			padding-left: 50rpx;
			position: relative;
			z-index: 1;
			margin-top: 10rpx;
			
			.title {
				font-size: 48rpx;
				color: #ffffff;
				font-weight: 600;
				margin-bottom: 12rpx;
				display: block;
				text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.2);
				position: relative;
				
				&::after {
					content: '';
					position: absolute;
					bottom: -8rpx;
					left: 0;
					width: 60rpx;
					height: 4rpx;
					background: $accent;
					border-radius: 2rpx;
				}
			}
			
			.subtitle {
				font-size: 28rpx;
				color: rgba(255, 255, 255, 0.9);
				font-weight: 400;
				text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
			}
		}
	}
	
	.loading-container, .error-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		margin-top: 120rpx;
		padding: 0 60rpx;
	}
	
	.loading-spinner {
		width: 60rpx;
		height: 60rpx;
		border: 4rpx solid rgba(30, 136, 229, 0.2);
		border-top-color: $primary;
		border-radius: 50%;
		animation: spin 1.2s linear infinite;
	}
	
	.loading-text, .error-text {
		margin-top: 30rpx;
		font-size: 28rpx;
		color: $text-secondary;
		text-align: center;
	}
	
	.error-text {
		color: $error;
		margin-bottom: 20rpx;
	}
	
	.retry-btn {
		margin-top: 30rpx;
		background: linear-gradient(135deg, $primary, $accent);
		color: #fff;
		font-size: 28rpx;
		padding: 16rpx 40rpx;
		border-radius: 40rpx;
		box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
		position: relative;
		overflow: hidden;
		
		&::after {
			content: '';
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background: rgba(255, 255, 255, 0.1);
			opacity: 0;
			transition: opacity 0.3s;
		}
		
		&:active::after {
			opacity: 1;
		}
	}
	
	.payment-content {
		padding: 30rpx;
		
		.order-card {
			background: $bg-main;
			border-radius: 20rpx;
			overflow: hidden;
			box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.08);
			margin-bottom: 30rpx;
			position: relative;
			
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 4rpx;
				background: linear-gradient(to right, $primary, $accent);
			}
			
			.order-header {
				padding: 30rpx;
				background: rgba(30, 136, 229, 0.05);
				border-bottom: 1px dashed rgba(0, 0, 0, 0.1);
				
				.order-title {
					font-size: 32rpx;
					font-weight: 600;
					color: $primary;
					margin-bottom: 10rpx;
					display: block;
					position: relative;
					padding-left: 20rpx;
					
					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 6rpx;
						height: 32rpx;
						background: $accent;
						border-radius: 3rpx;
					}
				}
				
				.order-no {
					font-size: 24rpx;
					color: $text-secondary;
					padding-left: 20rpx;
				}
			}
			
			.order-body {
				padding: 30rpx;
				
				.order-info-item {
					display: flex;
					justify-content: space-between;
					align-items: center;
					margin-bottom: 24rpx;
					padding: 10rpx 0;
					transition: all 0.3s ease;
					
					&:last-child {
						margin-bottom: 0;
					}
					
					&:hover {
						transform: translateX(4rpx);
					}
					
					.label {
						font-size: 28rpx;
						color: $text-secondary;
						position: relative;
						padding-left: 16rpx;
						
						&::before {
							content: '';
							position: absolute;
							left: 0;
							top: 50%;
							transform: translateY(-50%);
							width: 4rpx;
							height: 24rpx;
							background: $primary;
							border-radius: 2rpx;
						}
					}
					
					.price {
						display: flex;
						align-items: flex-end;
						position: relative;
						padding-bottom: 4rpx;
						
						&::after {
							content: '';
							position: absolute;
							bottom: 0;
							left: 0;
							right: 0;
							height: 2rpx;
							background: linear-gradient(to right, $accent, transparent);
						}
						
						.currency {
							font-size: 26rpx;
							color: $accent;
							font-weight: 600;
							margin-right: 4rpx;
						}
						
						.amount {
							font-size: 40rpx;
							color: $accent;
							font-weight: 700;
							line-height: 1;
						}
					}
					
					.status {
						font-size: 28rpx;
						padding: 6rpx 16rpx;
						border-radius: 20rpx;
						
						&.status-pending {
							background-color: rgba(255, 160, 0, 0.15);
							color: $warning;
						}
						
						&.status-processing {
							background-color: rgba(30, 136, 229, 0.15);
							color: $primary;
						}
						
						&.status-success {
							background-color: rgba(76, 175, 80, 0.15);
							color: $success;
						}
						
						&.status-cancelled {
							background-color: rgba(244, 67, 54, 0.15);
							color: $error;
						}
					}
					
					.countdown {
						font-size: 28rpx;
						color: $accent;
						font-weight: 600;
					}
					
					.value {
						font-size: 28rpx;
						color: $text-main;
						font-weight: 500;
					}
				}
			}
		}
		
		.payment-methods {
			background: $bg-main;
			border-radius: 20rpx;
			padding: 30rpx;
			margin-bottom: 30rpx;
			box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.08);
			position: relative;
			
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 4rpx;
				background: linear-gradient(to right, $primary, $accent);
			}
			
			.section-title {
				font-size: 32rpx;
				font-weight: 600;
				color: $primary;
				margin-bottom: 24rpx;
				position: relative;
				padding-left: 20rpx;
				
				&::before {
					content: '';
					position: absolute;
					left: 0;
					top: 50%;
					transform: translateY(-50%);
					width: 6rpx;
					height: 32rpx;
					background: $accent;
					border-radius: 3rpx;
				}
			}
			
			.method-list {
				.method-item {
					display: flex;
					align-items: center;
					padding: 24rpx 20rpx;
					border-bottom: 1px solid rgba(0, 0, 0, 0.05);
					transition: all 0.3s ease;
					border-radius: 12rpx;
					
					&:last-child {
						border-bottom: none;
					}
					
					&:active {
						background-color: rgba(30, 136, 229, 0.05);
						transform: scale(0.99);
					}
					
					&.active {
						background-color: rgba(30, 136, 229, 0.08);
					}
					
					.method-icon {
						width: 80rpx;
						height: 80rpx;
						background: rgba(30, 136, 229, 0.1);
						border-radius: 50%;
						display: flex;
						align-items: center;
						justify-content: center;
						margin-right: 20rpx;
						
						.payment-icon {
							width: 50rpx;
							height: 50rpx;
						}
					}
					
					.method-info {
						flex: 1;
						
						.method-name {
							font-size: 30rpx;
							color: $text-main;
							font-weight: 500;
							margin-bottom: 6rpx;
							display: block;
						}
						
						.method-desc {
							font-size: 24rpx;
							color: $text-hint;
						}
					}
					
					.method-check {
						.check-circle {
							width: 40rpx;
							height: 40rpx;
							border-radius: 50%;
							border: 2rpx solid #ccc;
							display: flex;
							align-items: center;
							justify-content: center;
							
							&.checked {
								border-color: $primary;
								background-color: $primary;
								position: relative;
								
								&::after {
									content: '';
									width: 20rpx;
									height: 10rpx;
									border: 2rpx solid #fff;
									border-top: none;
									border-right: none;
									transform: rotate(-45deg);
									position: absolute;
									top: 12rpx;
									left: 8rpx;
								}
							}
						}
					}
				}
			}
		}
		
		.payment-action {
			margin-top: 60rpx;
			margin-bottom: 120rpx;
			display: flex;
			flex-direction: column;
			align-items: center;
			
			.pay-btn {
				width: 90%;
				height: 90rpx;
				background: linear-gradient(135deg, $primary, $accent);
				color: #fff;
				font-size: 32rpx;
				font-weight: 500;
				border-radius: 45rpx;
				box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
				display: flex;
				align-items: center;
				justify-content: center;
				transition: all 0.3s ease;
				position: relative;
				overflow: hidden;
				
				&::after {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background: rgba(255, 255, 255, 0.1);
					opacity: 0;
					transition: opacity 0.3s;
				}
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 6rpx rgba(30, 136, 229, 0.15);
					
					&::after {
						opacity: 1;
					}
				}
				
				&[disabled] {
					background: linear-gradient(135deg, #B0BEC5, #90A4AE);
					box-shadow: none;
					
					&::after {
						display: none;
					}
				}
			}
			
			.cancel-order {
				margin-top: 30rpx;
				font-size: 28rpx;
				color: $text-secondary;
				text-decoration: underline;
				transition: all 0.3s ease;
				padding: 10rpx 20rpx;
				
				&:active {
					transform: scale(0.95);
					color: $error;
				}
			}
		}
	}
	
	@keyframes spin {
		0% {
			transform: rotate(0deg);
		}
		100% {
			transform: rotate(360deg);
		}
	}
	
	@keyframes patternMove {
		0% {
			background-position: 0 0, 12rpx 12rpx;
		}
		100% {
			background-position: 24rpx 0, 36rpx 12rpx;
		}
	}
</style> 