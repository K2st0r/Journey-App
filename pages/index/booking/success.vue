<template>
	<view class="success-container">
		<!-- 顶部标题区域 -->
		<view class="header" :class="headerClass">
			<view class="title-box">
				<text class="title">{{ pageTitle }}</text>
				<text class="subtitle">{{ pageSubtitle }}</text>
			</view>
		</view>
		
		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载订单信息...</text>
		</view>
		
		<!-- 错误提示 -->
		<view class="error-container" v-else-if="hasError">
			<uni-icons type="error" size="50" color="#d81e06"></uni-icons>
			<text class="error-text">{{ errorMsg }}</text>
			<button class="retry-btn" @tap="loadOrderDetail">重新加载</button>
		</view>
		
		<!-- 成功内容 -->
		<view class="success-content" v-else>
			<!-- 状态图标 -->
			<view class="success-icon">
				<view class="icon-circle" :class="statusIconClass">
					<uni-icons :type="statusIcon" size="80" color="#fff"></uni-icons>
				</view>
				<view class="success-message" :class="statusTextClass">{{ statusText }}</view>
			</view>
			
			<!-- 订单信息卡片 -->
			<view class="order-card">
				<view class="order-header">
					<text class="order-title">订单信息</text>
					<text class="order-no">订单号：{{ orderNo }}</text>
				</view>
				
				<view class="order-body">
					<view class="qr-code" v-if="orderStatus === 2">
						<view class="qr-image">
							<canvas canvas-id="qrcode" class="qr-canvas"></canvas>
						</view>
						<text class="qr-tip">请凭此二维码入园</text>
					</view>
					
					<!-- 非支付成功状态 -->
					<view v-if="orderStatus !== 2" class="payment-needed" :class="statusBoxClass">
						<view class="payment-status">
							<uni-icons :type="statusBoxIcon" size="32" :color="statusBoxColor"></uni-icons>
							<text :style="{ color: statusBoxColor }">{{ statusBoxText }}</text>
						</view>
						<button v-if="orderStatus === 0" class="continue-pay-btn" @tap="continuePay">继续支付</button>
					</view>
					
					<view class="order-info-list">
						<view class="info-item">
							<text class="label">门票类型</text>
							<text class="value">{{ ticketName || '预约门票' }}</text>
						</view>
						<view class="info-item">
							<text class="label">购买数量</text>
							<text class="value">{{ quantity || 1 }}张</text>
						</view>
						<view class="info-item">
							<text class="label">参观日期</text>
							<text class="value">{{ visitDate || '2023-06-01' }}</text>
						</view>
						<view class="info-item">
							<text class="label">游客姓名</text>
							<text class="value">{{ visitorName || '游客' }}</text>
						</view>
						<view class="info-item">
							<text class="label">联系电话</text>
							<text class="value">{{ visitorPhone || '未提供' }}</text>
						</view>
						<view class="info-item">
							<text class="label">订单状态</text>
							<text class="value status-value" :class="orderStatusClass">{{ orderStatusText }}</text>
						</view>
						<!-- 退款信息（如有）-->
						<view class="info-item" v-if="orderStatus === 5 || orderStatus === 6">
							<text class="label">退款金额</text>
							<text class="value">¥{{ refundAmount || '0.00' }}</text>
						</view>
						<view class="info-item" v-if="orderStatus === 6">
							<text class="label">退款时间</text>
							<text class="value">{{ refundTime || '-' }}</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 使用说明 -->
			<view class="usage-info" v-if="orderStatus === 2">
				<view class="section-title">使用说明</view>
				<view class="info-list">
					<view class="info-item">
						<view class="icon-container">
							<uni-icons type="calendar" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>门票有效期：{{ visitDate || '2023-06-01' }}当天有效</text>
						</view>
					</view>
					<view class="info-item">
						<view class="icon-container">
							<uni-icons type="info" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>请在景区开放时间内入园</text>
						</view>
					</view>
					<view class="info-item">
						<view class="icon-container">
							<uni-icons type="paperplane" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>入园时请出示电子门票二维码</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 退款说明 -->
			<view class="usage-info refund-info" v-if="orderStatus === 5 || orderStatus === 6">
				<view class="section-title">退款说明</view>
				<view class="info-list">
					<view class="info-item">
						<view class="icon-container">
							<uni-icons type="help" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>{{ orderStatus === 5 ? '退款正在处理中，预计1-3个工作日到账' : '退款已完成，请检查您的支付账户' }}</text>
						</view>
					</view>
					<view class="info-item" v-if="orderStatus === 5">
						<view class="icon-container">
							<uni-icons type="info" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>如超过3个工作日未收到退款，请联系客服</text>
						</view>
					</view>
					<view class="info-item">
						<view class="icon-container">
							<uni-icons type="paperplane" size="16" color="#8B4513"></uni-icons>
						</view>
						<view class="text-container">
							<text>退款问题请联系景区客服：0000-0000000</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 操作按钮 -->
			<view class="action-buttons">
				<button v-if="orderStatus === 2" class="action-btn primary-btn" @tap="saveTicket">保存门票</button>
				<button v-else-if="orderStatus === 0" class="action-btn primary-btn" @tap="continuePay">继续支付</button>
				<button class="action-btn outline-btn" @tap="viewMyTickets">查看我的门票</button>
				<button class="action-btn text-btn" @tap="backToHome">返回首页</button>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';
	import UQRCode from 'uqrcodejs';
	
	export default {
		data() {
			return {
				orderNo: '',
				ticketName: '',
				quantity: 1,
				visitDate: '',
				visitorName: '',
				visitorPhone: '',
				orderStatus: 2, // 默认为已支付 0-待支付 1-支付中 2-已支付 3-已取消 5-退款中 6-已退款
				isLoading: true,
				hasError: false,
				errorMsg: '加载失败，请重试',
				refundAmount: '0.00', // 退款金额
				refundTime: '', // 退款时间
				qrCodeGenerated: false, // 二维码是否已生成
				qrCodeSize: 280, // 二维码尺寸(rpx转px后的值)
				fromTickets: false // 是否从我的门票页面进入
			};
		},
		computed: {
			// 页面标题
			pageTitle() {
				const titleMap = {
					0: '订单详情',
					1: '订单处理中',
					2: '支付成功',
					3: '订单已取消',
					5: '退款处理中',
					6: '退款成功'
				};
				return titleMap[this.orderStatus] || '门票详情';
			},
			// 页面副标题
			pageSubtitle() {
				const subtitleMap = {
					0: '您的订单等待支付',
					1: '订单正在处理中',
					2: '您的门票已预订成功',
					3: '门票订单已取消',
					5: '您的退款正在处理中',
					6: '退款已返回您的账户'
				};
				return subtitleMap[this.orderStatus] || '查看订单详情';
			},
			// 页眉样式类
			headerClass() {
				const classMap = {
					0: 'header-pending',
					1: 'header-processing',
					2: 'header-success',
					3: 'header-cancelled',
					5: 'header-refunding',
					6: 'header-refunded'
				};
				return classMap[this.orderStatus] || '';
			},
			// 状态图标
			statusIcon() {
				const iconMap = {
					0: 'info',
					1: 'spinner',
					2: 'checkmarkempty',
					3: 'closeempty',
					5: 'loop',
					6: 'refreshempty'
				};
				return iconMap[this.orderStatus] || 'info';
			},
			// 图标样式类
			statusIconClass() {
				const classMap = {
					0: 'icon-pending',
					1: 'icon-processing',
					2: 'icon-success',
					3: 'icon-cancelled',
					5: 'icon-refunding',
					6: 'icon-refunded'
				};
				return classMap[this.orderStatus] || '';
			},
			// 状态文本
			statusText() {
				const textMap = {
					0: '等待支付',
					1: '支付处理中',
					2: '支付成功',
					3: '订单已取消',
					5: '退款处理中',
					6: '退款成功'
				};
				return textMap[this.orderStatus] || '未知状态';
			},
			// 状态文本样式类
			statusTextClass() {
				const classMap = {
					0: 'status-pending',
					1: 'status-processing',
					2: 'status-success',
					3: 'status-cancelled',
					5: 'status-refunding',
					6: 'status-refunded'
				};
				return classMap[this.orderStatus] || '';
			},
			// 订单状态文本
			orderStatusText() {
				const statusMap = {
					0: '待支付',
					1: '支付中',
					2: '已支付',
					3: '已取消',
					5: '退款中',
					6: '已退款'
				};
				return statusMap[this.orderStatus] || '未知状态';
			},
			// 订单状态样式类
			orderStatusClass() {
				const classMap = {
					0: 'status-pending',
					1: 'status-processing',
					2: 'status-success',
					3: 'status-cancelled',
					5: 'status-refunding',
					6: 'status-refunded'
				};
				return classMap[this.orderStatus] || '';
			},
			// 状态框图标
			statusBoxIcon() {
				const iconMap = {
					0: 'info',
					1: 'spinner',
					3: 'closeempty',
					5: 'loop',
					6: 'refreshempty'
				};
				return iconMap[this.orderStatus] || 'info';
			},
			// 状态框文本
			statusBoxText() {
				const textMap = {
					0: '等待支付',
					1: '支付处理中',
					3: '订单已取消',
					5: '退款处理中',
					6: '退款已成功'
				};
				return textMap[this.orderStatus] || '等待处理';
			},
			// 状态框颜色
			statusBoxColor() {
				const colorMap = {
					0: '#f39c12',
					1: '#3498db',
					3: '#d81e06',
					5: '#9b59b6',
					6: '#2ecc71'
				};
				return colorMap[this.orderStatus] || '#f39c12';
			},
			// 状态框样式
			statusBoxClass() {
				const classMap = {
					0: 'box-pending',
					1: 'box-processing',
					3: 'box-cancelled',
					5: 'box-refunding',
					6: 'box-refunded'
				};
				return classMap[this.orderStatus] || '';
			}
		},
		onLoad(options) {
			// 获取订单号
			if(options.orderNo) {
				this.orderNo = options.orderNo;
				
				// 检查是否从我的门票页面进入
				if(options.fromTickets === 'true') {
					this.fromTickets = true;
					console.log('从我的门票页面进入success页面');
				}
				
				// 检查URL中是否包含状态参数
				if(options.status !== undefined) {
					// 转换为数字类型
					const status = parseInt(options.status);
					if(!isNaN(status) && status >= 0 && status <= 6) {
						console.log('从URL参数获取订单状态:', status);
						this.orderStatus = status;
					}
				}
				
				// 加载订单详情
				this.loadOrderDetail();
			} else {
				this.hasError = true;
				this.isLoading = false;
				this.errorMsg = '缺少订单号参数';
			}
		},
		onReady() {
			// 页面渲染完成后，如果是支付成功状态且二维码未生成，则生成二维码
			console.log('页面渲染完成，检查二维码生成状态');
			if (this.orderStatus === 2 && !this.qrCodeGenerated && !this.isLoading) {
				console.log('页面已准备好，开始生成二维码');
				setTimeout(() => {
					this.generateQRCode();
				}, 1000);
			}
		},
		// 拦截系统返回按钮，防止返回到支付页面
		onBackPress() {
			// 如果是从我的门票页面进入的，允许正常返回，不拦截
			if (this.fromTickets) {
				console.log('从我的门票页面进入，允许正常返回');
				return false; // 不阻止默认返回行为
			}
			
			// 如果是从支付流程进入的，引导用户到合适的页面
			console.log('支付成功页面拦截返回操作，防止回到支付页面');
			uni.showModal({
				title: '提示',
				content: '支付已完成，请选择您要查看的页面',
				cancelText: '返回首页',
				confirmText: '查看门票',
				success: (res) => {
					if (res.confirm) {
						// 用户选择查看门票
						this.goToMyTickets();
					} else {
						// 用户选择返回首页
						this.backToHome();
					}
				}
			});
			// 返回true阻止默认返回行为
			return true;
		},
		methods: {
			// 加载订单详情
			loadOrderDetail() {
				this.isLoading = true;
				this.hasError = false;
				
				try {
					// 尝试从本地存储获取订单基本信息
					const lastPaidOrder = uni.getStorageSync('lastPaidOrder');
					if (lastPaidOrder && lastPaidOrder.orderNo === this.orderNo) {
						console.log('从本地存储获取订单信息:', lastPaidOrder);
						// 只使用基本信息，不使用状态信息
						this.ticketName = lastPaidOrder.ticketName || '预约门票';
						this.quantity = lastPaidOrder.quantity || 1;
						this.visitDate = lastPaidOrder.visitDate || '';
						this.visitorName = lastPaidOrder.visitorName || '';
						this.visitorPhone = lastPaidOrder.visitorPhone || '';
						// 不再强制设置orderStatus为2，而是从API获取最新状态
					}
					
					// 无论是否从本地获取过基本信息，都要从API获取最新订单状态
					this.loadOrderFromApi();
				} catch (e) {
					console.error('从本地获取订单信息失败:', e);
					this.loadOrderFromApi();
				}
			},
			
			// 从API加载订单详情
			async loadOrderFromApi() {
				try {
					// 调用门票订单API获取订单详情
					const res = await api.tickets.getTicketOrderDetail(this.orderNo);
					if (res.code === 200 && res.data) {
						const orderData = res.data;
						this.ticketName = orderData.ticketName || '预约门票';
						this.quantity = orderData.quantity || 1;
						this.visitDate = orderData.visitDate || '';
						this.visitorName = orderData.visitorName || '';
						this.visitorPhone = orderData.visitorPhone || '';
						// 设置订单状态
						this.orderStatus = orderData.status || this.orderStatus || 0;
						
						// 如果有退款信息
						if (this.orderStatus === 5 || this.orderStatus === 6) {
							this.refundAmount = orderData.refundAmount || '0.00';
							this.refundTime = orderData.refundTime || '';
						}
						
						console.log('从API获取订单信息成功:', orderData);
					} else {
						throw new Error(res.message || '获取门票订单详情失败');
					}
					
					this.isLoading = false;
					
					// 如果订单状态是已支付，生成二维码
					if (this.orderStatus === 2) {
						// 延时生成二维码，确保页面渲染完成
						this.$nextTick(() => {
							setTimeout(() => {
								this.generateQRCode();
							}, 500);
						});
					}
				} catch (error) {
					console.error('获取门票订单详情API异常:', error);
					// 使用默认数据
					this.useDefaultData();
					this.hasError = true;
					this.errorMsg = error.message || '获取订单信息失败，请重试';
					this.isLoading = false;
				}
			},
			
			// 使用默认数据（当API请求失败时）
			useDefaultData() {
				// 使用模拟数据
				this.ticketName = '预约门票';
				this.quantity = 1;
				this.visitDate = new Date().toISOString().split('T')[0];
				this.visitorName = '游客';
				this.visitorPhone = '';
				// 保留当前状态，如果没有则使用待支付状态
				if (this.orderStatus === undefined || this.orderStatus === null) {
					this.orderStatus = 0; // 默认设为待支付
				}
			},
			
			// 生成二维码
			generateQRCode() {
				// 只有支付成功状态才生成二维码
				if (this.orderStatus !== 2) {
					console.log('订单状态不是已支付，无需生成二维码');
					return;
				}
				
				// 避免重复生成
				if (this.qrCodeGenerated) {
					console.log('二维码已生成，无需重复生成');
					return;
				}
				
				try {
					// 创建二维码内容，包含订单信息
					const qrData = JSON.stringify({
						orderNo: this.orderNo,
						ticketName: this.ticketName,
						visitorName: this.visitorName,
						visitDate: this.visitDate,
						quantity: this.quantity,
						timestamp: new Date().getTime()
					});
					
					// 获取uQRCode实例
					const qr = new UQRCode();
					// 设置二维码内容
					qr.data = qrData;
					// 设置二维码大小，转换rpx到px（大约除以2）
					qr.size = Math.floor(this.qrCodeSize / 2);
					// 设置二维码边距
					qr.margin = 10;
					// 提升二维码美观度
					qr.useDynamicSize = true;
					
					// 调用制作二维码方法
					qr.make();
					
					// 获取canvas上下文
					const canvasContext = uni.createCanvasContext('qrcode', this);
					// 设置uQRCode实例的canvas上下文
					qr.canvasContext = canvasContext;
					
					// 调用绘制方法将二维码图案绘制到canvas上
					qr.drawCanvas();
					
					// 标记二维码已生成
					this.qrCodeGenerated = true;
					console.log('二维码生成成功，内容:', qrData);
					
				} catch (error) {
					console.error('生成二维码失败:', error);
					uni.showToast({
						title: '二维码生成失败',
						icon: 'none'
					});
				}
			},
			
			// 保存门票
			saveTicket() {
				// 只有支付成功的订单才能保存门票
				if(this.orderStatus !== 2) {
					uni.showToast({
						title: '请先完成支付',
						icon: 'none'
					});
					return;
				}
				
				// 检查二维码是否已生成
				if (!this.qrCodeGenerated) {
					uni.showToast({
						title: '二维码未生成，请稍候重试',
						icon: 'none'
					});
					return;
				}
				
				// 显示加载提示
				uni.showLoading({
					title: '正在保存...',
					mask: true
				});
				
				// 延时保存，确保canvas绘制完成
				setTimeout(() => {
					uni.canvasToTempFilePath({
						canvasId: 'qrcode',
						fileType: 'png',
						width: Math.floor(this.qrCodeSize / 2),
						height: Math.floor(this.qrCodeSize / 2),
						success: res => {
							console.log('Canvas转换临时文件成功:', res);
							// 保存到相册
							uni.saveImageToPhotosAlbum({
								filePath: res.tempFilePath,
								success: saveRes => {
									uni.hideLoading();
									uni.showToast({
										title: '已保存到相册',
										icon: 'success'
									});
									console.log('二维码保存到相册成功');
								},
								fail: saveErr => {
									uni.hideLoading();
									console.error('保存到相册失败:', saveErr);
									uni.showToast({
										title: '保存失败，请检查相册权限',
										icon: 'none'
									});
								}
							});
						},
						fail: err => {
							uni.hideLoading();
							console.error('Canvas转换临时文件失败:', err);
							uni.showToast({
								title: '保存失败，请重试',
								icon: 'none'
							});
						}
					}, this);
				}, 1000);
			},
			
			// 查看我的门票
			viewMyTickets() {
				this.goToMyTickets();
			},
			
			// 跳转到我的门票页面（统一处理）
			goToMyTickets() {
				// 检查并确保用户登录状态
				const token = uni.getStorageSync('token');
				const userInfo = uni.getStorageSync('userInfo');
				
				if (token && userInfo) {
					console.log('查看我的门票：用户已登录，保持登录状态');
				} else {
					console.warn('查看我的门票：用户登录状态丢失，可能需要重新登录');
				}
				
				// 先跳转到 booking.vue 页面，清空页面栈，然后再跳转到 tickets.vue
				console.log('从 success 页面跳转：先到 booking 页面，再到 tickets 页面');
				uni.reLaunch({
					url: '/pages/index/booking/booking?autoGoToTickets=true',
					success: () => {
						console.log('成功跳转到预订页面，将自动跳转到我的门票');
					},
					fail: (err) => {
						console.error('跳转预订页面失败:', err);
						// 如果失败，直接跳转到我的门票页面
						uni.navigateTo({
							url: '/pages/user/tickets?fromSuccess=true',
							fail: (navErr) => {
								console.error('直接跳转我的门票也失败:', navErr);
								// 最后尝试跳转到个人中心
								uni.switchTab({
									url: '/pages/my/my'
								});
								uni.showToast({
									title: '跳转失败，请从个人中心进入我的门票',
									icon: 'none'
								});
							}
						});
					}
				});
			},
			
			// 返回首页
			backToHome() {
				// 使用reLaunch清空页面栈后再切换到首页标签
				uni.reLaunch({
					url: '/pages/index/index',
					success: () => {
						console.log('成功返回首页，已清空页面栈');
					},
					fail: (err) => {
						console.error('reLaunch到首页失败:', err);
						// 如果reLaunch失败，使用switchTab
						uni.switchTab({
							url: '/pages/index/index'
						});
					}
				});
			},
			
			// 继续支付
			continuePay() {
				if(this.orderStatus !== 0) {
					uni.showToast({
						title: '订单状态已改变，无法支付',
						icon: 'none'
					});
					return;
				}
				
				// 跳转到支付页面 - 使用reLaunch清空页面栈
				uni.reLaunch({
					url: `/pages/index/booking/payment?orderNo=${this.orderNo}&fromSuccess=true`,
					success: () => {
						console.log('成功跳转到支付页面，已清空页面栈');
					},
					fail: (err) => {
						console.error('跳转支付页面失败:', err);
						// 如果reLaunch失败，使用redirectTo
						uni.redirectTo({
							url: `/pages/index/booking/payment?orderNo=${this.orderNo}&fromSuccess=true`
						});
					}
				});
			}
		}
	}
</script>

<style lang="scss">
	// 主题色变量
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
	
	.success-container {
		min-height: 100vh;
		background: linear-gradient(135deg, #F9FCFF 0%, #E1F5FE 100%);
		padding-bottom: 120rpx;
		position: relative;
	}
	
	.loading-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		padding-top: 200rpx;
		
		.loading-spinner {
			width: 60rpx;
			height: 60rpx;
			border: 4rpx solid rgba(30, 136, 229, 0.2);
			border-top-color: rgba(30, 136, 229, 0.8);
			border-radius: 50%;
			animation: spin 1.2s linear infinite;
		}
		
		.loading-text {
			margin-top: 30rpx;
			font-size: 28rpx;
			color: $text-secondary;
		}
	}
	
	.error-container {
		padding-top: 200rpx;
		display: flex;
		flex-direction: column;
		align-items: center;
		
		.error-text {
			margin: 30rpx 0;
			font-size: 28rpx;
			color: $error;
		}
		
		.retry-btn {
			background: linear-gradient(135deg, $primary, $accent);
			color: #fff;
			font-size: 28rpx;
			padding: 16rpx 40rpx;
			border-radius: 40rpx;
			box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
		}
	}
	
	.header {
		background: linear-gradient(120deg, $primary 0%, #5AB6F9 30%, $accent 100%);
		padding: 80rpx 40rpx 100rpx;
		position: relative;
		border-bottom-left-radius: 40rpx;
		border-bottom-right-radius: 40rpx;
		box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.15);
		overflow: hidden;
		
		// 不同状态头部背景色
		&.header-success {
			background: linear-gradient(135deg, #27ae60 0%, #2ecc71 50%, #3fd680 100%);
		}
		
		&.header-pending {
			background: linear-gradient(135deg, $accent 0%, #FFC107 50%, #FFD54F 100%);
		}
		
		&.header-processing {
			background: linear-gradient(135deg, $primary 0%, #42A5F5 50%, #64B5F6 100%);
		}
		
		&.header-cancelled {
			background: linear-gradient(135deg, #c0392b 0%, $error 50%, #EF5350 100%);
		}
		
		&.header-refunding {
			background: linear-gradient(135deg, #8e44ad 0%, #9b59b6 50%, #a569bd 100%);
		}
		
		&.header-refunded {
			background: linear-gradient(135deg, $teal 0%, #26C6DA 50%, #4DD0E1 100%);
		}
		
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
		
		.title-box {
			text-align: center;
			position: relative;
			z-index: 1;
			
			.title {
				font-size: 48rpx;
				color: #ffffff;
				font-weight: 600;
				margin-bottom: 12rpx;
				display: block;
				text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.2);
			}
			
			.subtitle {
				font-size: 28rpx;
				color: rgba(255, 255, 255, 0.9);
				font-weight: 400;
				text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
			}
		}
	}
	
	.success-content {
		padding: 0 30rpx;
		margin-top: -60rpx;
		position: relative;
		z-index: 10;
		
		.success-icon {
			display: flex;
			flex-direction: column;
			align-items: center;
			margin-bottom: 40rpx;
			
			.icon-circle {
				width: 160rpx;
				height: 160rpx;
				border-radius: 50%;
				display: flex;
				align-items: center;
				justify-content: center;
				box-shadow: 0 6rpx 20rpx rgba(0, 0, 0, 0.3);
				margin-bottom: 20rpx;
				
				&.icon-success {
					background: linear-gradient(135deg, #2ecc71, #27ae60);
				}
				
				&.icon-pending {
					background: linear-gradient(135deg, #f39c12, #e67e22);
				}
				
				&.icon-processing {
					background: linear-gradient(135deg, #3498db, #2980b9);
				}
				
				&.icon-cancelled {
					background: linear-gradient(135deg, #e74c3c, #c0392b);
				}
				
				&.icon-refunding {
					background: linear-gradient(135deg, #9b59b6, #8e44ad);
				}
				
				&.icon-refunded {
					background: linear-gradient(135deg, #1abc9c, #16a085);
				}
			}
			
			.success-message {
				font-size: 36rpx;
				font-weight: 600;
				
				&.status-success {
					color: #2ecc71;
				}
				
				&.status-pending {
					color: #f39c12;
				}
				
				&.status-processing {
					color: #3498db;
				}
				
				&.status-cancelled {
					color: #e74c3c;
				}
				
				&.status-refunding {
					color: #9b59b6;
				}
				
				&.status-refunded {
					color: #1abc9c;
				}
			}
		}
		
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
				z-index: 1;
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
				
				.payment-needed {
					display: flex;
					flex-direction: column;
					align-items: center;
					margin-bottom: 30rpx;
					padding: 20rpx;
					background-color: rgba(249, 244, 235, 0.5);
					border-radius: 12rpx;
					
					// 不同状态框样式
					&.box-pending {
						border: 1px dashed $accent;
						background-color: rgba(255, 160, 0, 0.05);
					}
					
					&.box-processing {
						border: 1px dashed $primary;
						background-color: rgba(30, 136, 229, 0.05);
					}
					
					&.box-cancelled {
						border: 1px dashed $error;
						background-color: rgba(244, 67, 54, 0.05);
					}
					
					&.box-refunding {
						border: 1px dashed #9b59b6;
						background-color: rgba(155, 89, 182, 0.05);
					}
					
					&.box-refunded {
						border: 1px dashed $teal;
						background-color: rgba(0, 172, 193, 0.05);
					}
					
					.payment-status {
						display: flex;
						align-items: center;
						margin-bottom: 16rpx;
						
						uni-icons {
							margin-right: 10rpx;
						}
						
						text {
							font-size: 28rpx;
							font-weight: 500;
						}
					}
					
					.continue-pay-btn {
						background: linear-gradient(135deg, $accent, #F57C00);
						color: #fff;
						font-size: 28rpx;
						padding: 10rpx 30rpx;
						border-radius: 40rpx;
						margin-top: 10rpx;
						box-shadow: 0 4rpx 8rpx rgba(255, 160, 0, 0.2);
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
				}
				
				.qr-code {
					display: flex;
					flex-direction: column;
					align-items: center;
					margin-bottom: 30rpx;
					
					.qr-image {
						width: 320rpx;
						height: 320rpx;
						background: #fff;
						padding-bottom: 8px;
						padding-right: 5px;
						box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.1);
						margin-bottom: 16rpx;
						display: flex;
						align-items: center;
						justify-content: center;
						border-radius: 12rpx;
						
						.qr-canvas {
							display: block;
							border-radius: 8rpx;
						}
					}
					
					.qr-tip {
						font-size: 26rpx;
						color: #666;
					}
				}
				
				.order-info-list {
					.info-item {
						display: flex;
						justify-content: space-between;
						align-items: center;
						padding: 20rpx 0;
						border-bottom: 1px solid rgba(0, 0, 0, 0.05);
						transition: all 0.3s ease;
						
						&:last-child {
							border-bottom: none;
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
						
						.value {
							font-size: 28rpx;
							color: $text-main;
							font-weight: 500;
							
							&.status-value {
								padding: 6rpx 16rpx;
								border-radius: 20rpx;
								font-size: 24rpx;
								
								&.status-pending {
									background-color: rgba(255, 160, 0, 0.15);
									color: $accent;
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
								
								&.status-refunding {
									background-color: rgba(155, 89, 182, 0.15);
									color: #9b59b6;
								}
								
								&.status-refunded {
									background-color: rgba(0, 172, 193, 0.15);
									color: $teal;
								}
							}
						}
					}
				}
			}
		}
		
		.usage-info {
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
			
			&.refund-info::before {
				background: linear-gradient(to right, #9b59b6, $teal);
			}
			
			.section-title {
				font-size: 32rpx;
				font-weight: 600;
				color: $primary;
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
					height: 32rpx;
					background: $accent;
					border-radius: 3rpx;
				}
			}
			
			.info-list {
				.info-item {
					display: flex;
					align-items: center;
					margin-bottom: 16rpx;
					padding: 10rpx 10rpx 10rpx 5rpx;
					background: rgba(30, 136, 229, 0.03);
					border-radius: 12rpx;
					transition: all 0.3s ease;
					
					&:last-child {
						margin-bottom: 0;
					}
					
					&:hover {
						background: rgba(30, 136, 229, 0.05);
						transform: translateX(4rpx);
					}
					
					.icon-container {
						display: flex;
						align-items: center;
						justify-content: center;
						margin-left: 8rpx;
						margin-right: 20rpx;
						flex-shrink: 0;
						
						uni-icons {
							color: $primary;
						}
					}
					
					.text-container {
						flex: 1;
						
						text {
							font-size: 26rpx;
							color: $text-secondary;
							line-height: 1.6;
						}
					}
				}
			}
		}
		
		.action-buttons {
			display: flex;
			flex-direction: column;
			align-items: center;
			margin: 60rpx 0;
			
			.action-btn {
				width: 80%;
				height: 90rpx;
				border-radius: 45rpx;
				display: flex;
				align-items: center;
				justify-content: center;
				margin-bottom: 30rpx;
				font-size: 32rpx;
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
					
					&::after {
						opacity: 1;
					}
				}
				
				&.primary-btn {
					background: linear-gradient(135deg, $primary, $accent);
					color: #fff;
					box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
				}
				
				&.outline-btn {
					background: #fff;
					color: $primary;
					border: 1px solid $primary;
				}
				
				&.text-btn {
					background: $bg-card;
					color: $text-secondary;
				}
			}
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
	
	@keyframes spin {
		0% { transform: rotate(0deg); }
		100% { transform: rotate(360deg); }
	}
</style> 