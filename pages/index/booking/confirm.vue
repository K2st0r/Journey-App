<template>
	<view class="confirm-container">
		<!-- 顶部标题区域 -->
		<view class="header">
			<!-- 返回按钮 -->
			<view class="back-btn" @tap="goBack">
				<uni-icons type="back" size="22" color="#fff"></uni-icons>
			</view>

			<view class="title-box">
				<text class="title">门票详情</text>
				<text class="subtitle">确认订单信息</text>
			</view>
		</view>

		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">正在加载门票信息...</text>
		</view>

		<!-- 错误提示 -->
		<view class="error-container" v-else-if="hasError">
			<uni-icons type="error" size="50" color="#d81e06"></uni-icons>
			<text class="error-text">{{ errorMsg }}</text>
			<button class="retry-btn" @tap="getTicketDetail">重新加载</button>
		</view>

		<!-- 门票详情 -->
		<view class="ticket-detail" v-else-if="ticketInfo">
			<!-- 门票基本信息 -->
			<view class="ticket-card">
				<view class="ticket-header">
					<view class="ticket-name">{{ ticketInfo.name }}</view>
					<view class="ticket-status"
						:class="{'status-active': ticketInfo.status === 1, 'status-inactive': ticketInfo.status !== 1}">
						{{ ticketInfo.status === 1 ? '在售' : '停售' }}
					</view>
				</view>

				<view class="ticket-content">
					<view class="ticket-desc">{{ ticketInfo.description }}</view>
					<view class="ticket-meta">
						<view class="price">
							<text class="currency">¥</text>
							<text class="amount">{{ formatPrice(ticketInfo.price) }}</text>
						</view>
						<view class="stock">
							<uni-icons type="info" size="14" color="#666"></uni-icons>
							<text>剩余: {{ ticketInfo.stock }}</text>
						</view>
						<view class="limit">
							<uni-icons type="calendar" size="14" color="#666"></uni-icons>
							<text>日限: {{ ticketInfo.daily_limit }}</text>
						</view>
					</view>
				</view>
			</view>

			<!-- 订单信息 -->
			<view class="order-info">
				<view class="section-title">订单信息</view>
				<view class="info-item">
					<text class="label">购买数量</text>
					<view class="quantity-control">
						<view class="quantity-btn" @tap="decreaseQuantity" :class="{'disabled': quantity <= 1}">-</view>
						<input type="number" v-model="quantity" class="quantity-input" />
						<view class="quantity-btn" @tap="increaseQuantity"
							:class="{'disabled': quantity >= maxQuantity}">+</view>
					</view>
				</view>
				<view class="info-item">
					<text class="label">总价</text>
					<view class="total-price">
						<text class="currency">¥</text>
						<text class="amount">{{ formatPrice(totalPrice) }}</text>
					</view>
				</view>
			</view>

			<!-- 访客信息 -->
			<view class="visitor-info">
				<view class="section-title">访客信息</view>
				
				<!-- 访客信息选择器 -->
				<view class="visitor-selector">
					<view class="selector-header">
						<text class="selector-title">选择访客</text>
						<view class="selector-actions">
							<view class="action-btn" @tap="showVisitorManager">
								<uni-icons :type="isManagingVisitors ? 'closeempty' : 'settings'" size="16" color="#fff"></uni-icons>
								<text>{{ isManagingVisitors ? '退出管理' : '访客管理' }}</text>
							</view>
						</view>
					</view>
					
					<scroll-view scroll-x="true" class="visitor-list">
						<view class="visitor-item add-new" @tap="showAddVisitor">
							<view class="add-icon">+</view>
							<text>新增</text>
						</view>
						<view 
							v-for="(visitor, index) in visitorList" 
							:key="index" 
							class="visitor-item"
							:class="{'active': selectedVisitorIndex === index}"
							@tap="selectVisitor(index)">
							<view class="visitor-avatar">{{ visitor.visitorName.substring(0, 1) }}</view>
							<text class="visitor-name">{{ visitor.visitorName }}</text>
							<view class="visitor-check" v-if="selectedVisitorIndex === index && !isManagingVisitors">
								<uni-icons type="checkmarkempty" size="16" color="#8B4513"></uni-icons>
							</view>
							<!-- 删除按钮，只在管理模式下显示 -->
							<view class="visitor-delete" v-if="isManagingVisitors" @tap.stop="deleteVisitor(index)">
								<uni-icons type="closeempty" size="14" color="#fff"></uni-icons>
							</view>
						</view>
					</scroll-view>
				</view>
				
				<view class="form-item">
					<text class="label">参观日期</text>
					<picker mode="date" :value="visitDate" :start="today" :end="maxDate" @change="onDateChange">
						<view class="picker-value" :class="{'has-value': visitDate}">{{ visitDate || '请选择参观日期' }}</view>
					</picker>
				</view>
				<view class="form-item">
					<text class="label">访客姓名</text>
					<input type="text" v-model="visitorName" placeholder="请输入访客姓名" class="input-field" />
				</view>
				<view class="form-item">
					<text class="label">手机号码</text>
					<input type="number" v-model="visitorPhone" placeholder="请输入手机号码" class="input-field"
						maxlength="11" />
				</view>
				<view class="form-item">
					<text class="label">身份证号</text>
					<input type="idcard" v-model="visitorIdCard" placeholder="请输入身份证号" class="input-field"
						maxlength="18" />
				</view>
				
				<!-- 保存访客信息 -->
				<view class="save-visitor">
					<checkbox-group @change="onCheckboxChange">
						<label class="save-checkbox">
							<checkbox value="save" color="#8B4513" :checked="saveVisitor" />
							<text>保存访客信息以便下次使用</text>
						</label>
					</checkbox-group>
				</view>
			</view>

			<!-- 使用说明 -->
			<view class="usage-info">
				<view class="section-title">使用说明</view>
				<view class="info-list">
					<view class="info-item">
						<uni-icons type="calendar" size="16" color="#8B4513"></uni-icons>
						<text>门票有效期：购买日起30天内有效</text>
					</view>
					<view class="info-item">
						<uni-icons type="info" size="16" color="#8B4513"></uni-icons>
						<text>每人每天限购{{ ticketInfo.daily_limit }}张</text>
					</view>
					<view class="info-item">
						<uni-icons type="paperplane" size="16" color="#8B4513"></uni-icons>
						<text>入园时请出示电子门票</text>
					</view>
				</view>
			</view>

			<!-- 底部操作栏 -->
			<view class="bottom-bar">
				<view class="price-info">
					<text>总计：</text>
					<view class="total-price">
						<text class="currency">¥</text>
						<text class="amount">{{ formatPrice(totalPrice) }}</text>
					</view>
				</view>
				<button class="submit-btn" @tap="submitOrder" :disabled="!canSubmit">
					{{ submitBtnText }}
				</button>
			</view>
		</view>

		<!-- 底部装饰元素 -->
		<view class="bottom-decoration">
			<view class="deco-pattern"></view>
		</view>
		
		<!-- 新增访客弹出层 -->
		<view class="popup-mask" v-if="showAddVisitorPopup" @tap="closeAddVisitorPopup"></view>
		<view class="popup-container" v-if="showAddVisitorPopup">
			<view class="popup-content" @tap.stop>
				<view class="popup-header">
					<text class="popup-title">新增访客</text>
					<view class="popup-close" @tap="closeAddVisitorPopup">
						<uni-icons type="closeempty" size="24" color="#333"></uni-icons>
					</view>
				</view>
				<view class="popup-body">
					<view class="popup-form-item">
						<text class="popup-form-label">访客姓名</text>
						<input type="text" v-model="newVisitor.name" placeholder="请输入访客姓名" class="popup-input" />
					</view>
					<view class="popup-form-item">
						<text class="popup-form-label">手机号码</text>
						<input type="number" v-model="newVisitor.phone" placeholder="请输入11位手机号" class="popup-input" maxlength="11" />
					</view>
					<view class="popup-form-item">
						<text class="popup-form-label">身份证号</text>
						<input type="idcard" v-model="newVisitor.idCard" placeholder="请输入18位身份证号" class="popup-input" maxlength="18" />
					</view>
					<view class="popup-form-tips">
						<text>身份证信息仅用于实名购票，平台会严格保护您的个人信息</text>
					</view>
				</view>
				<view class="popup-footer">
					<button class="popup-btn popup-cancel" @tap="closeAddVisitorPopup">取消</button>
					<button class="popup-btn popup-confirm" @tap="confirmAddVisitor">确认添加</button>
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
				ticketId: null,
				ticketInfo: null,
				isLoading: false,
				hasError: false,
				errorMsg: '加载失败，请重试',
				quantity: 1,
				maxQuantity: 1,
				// 访客信息字段
				visitDate: '',
				visitorName: '',
				visitorPhone: '',
				visitorIdCard: '',
				userId: null, // 用户ID，从本地存储获取
				isSubmitting: false,
				// 访客选择相关
				visitorList: [], // 访客列表
				selectedVisitorIndex: -1, // 选中的访客索引，-1表示未选择
				saveVisitor: false, // 是否保存访客信息
				showAddVisitorPopup: false, // 是否显示添加访客弹窗
				showVisitorManagerModal: false, // 是否显示访客管理弹窗
				isManagingVisitors: false, // 是否处于访客管理模式
				newVisitor: {
					name: '',
					phone: '',
					idCard: ''
				}, // 新增访客信息
			};
		},
		computed: {
			totalPrice() {
				if (!this.ticketInfo) return 0;
				return this.ticketInfo.price * this.quantity;
			},
			canSubmit() {
				return this.ticketInfo &&
					this.ticketInfo.status === 1 &&
					this.ticketInfo.stock > 0 &&
					this.quantity > 0 &&
					this.visitDate &&
					this.visitorName &&
					this.visitorPhone &&
					this.visitorIdCard;
			},
			submitBtnText() {
				if (this.isSubmitting) return '提交中...';
				if (!this.ticketInfo) return '加载中...';
				if (this.ticketInfo.status !== 1) return '已停售';
				if (this.ticketInfo.stock <= 0) return '已售罄';
				return '立即预订';
			},
			today() {
				const date = new Date();
				return date.toISOString().split('T')[0];
			},
			maxDate() {
				const date = new Date();
				date.setDate(date.getDate() + 30); // 最多可预约30天后的日期
				return date.toISOString().split('T')[0];
			}
		},
		onLoad(options) {
			if (options.id) {
				this.ticketId = options.id;
				this.getTicketDetail();
			} else {
				this.hasError = true;
				this.errorMsg = '门票ID不能为空';
			}

			// 获取用户ID - 改进登录检测逻辑
			this.getUserInfo();
			
			// 加载访客列表
			this.loadVisitorList();
		},
		methods: {
			// 加载访客列表
			loadVisitorList() {
				try {
					let visitorList = uni.getStorageSync('visitorList');
					
					// 检查是否是该用户的访客列表
					if (visitorList && Array.isArray(visitorList)) {
						console.log('从本地存储加载访客列表:', visitorList);
						this.visitorList = visitorList;
					} else {
						console.log('未找到访客列表或格式不正确，初始化空列表');
						this.visitorList = [];
					}
				} catch (e) {
					console.error('加载访客列表失败:', e);
					this.visitorList = [];
				}
			},
			
			// 选择访客
			selectVisitor(index) {
				// 如果处于管理模式，不执行选择操作
				if (this.isManagingVisitors) {
					return;
				}
				
				if (index >= 0 && index < this.visitorList.length) {
					const visitor = this.visitorList[index];
					this.visitorName = visitor.visitorName;
					this.visitorPhone = visitor.visitorPhone;
					this.visitorIdCard = visitor.visitorIdCard;
					this.selectedVisitorIndex = index;
					
					uni.showToast({
						title: '已选择访客信息',
						icon: 'none'
					});
				}
			},
			
			// 显示添加访客弹窗
			showAddVisitor() {
				this.showAddVisitorPopup = true;
			},
			
			// 关闭添加访客弹窗
			closeAddVisitorPopup() {
				this.showAddVisitorPopup = false;
				// 清空新访客表单数据
				this.newVisitor = {
					name: '',
					phone: '',
					idCard: ''
				};
			},
			
			// 确认添加新访客
			confirmAddVisitor() {
				// 表单验证
				if (!this.validateVisitorForm()) {
					return;
				}
				
				// 创建新访客对象
				const newVisitor = {
					visitorName: this.newVisitor.name,
					visitorPhone: this.newVisitor.phone,
					visitorIdCard: this.newVisitor.idCard,
					createTime: new Date().toISOString()
				};
				
				// 检查是否有重复，根据手机号和身份证号
				const existIndex = this.visitorList.findIndex(
					v => v.visitorPhone === newVisitor.visitorPhone || v.visitorIdCard === newVisitor.visitorIdCard
				);
				
				if (existIndex >= 0) {
					// 更新现有访客信息
					this.visitorList[existIndex] = newVisitor;
					this.selectedVisitorIndex = existIndex;
				} else {
					// 添加新访客
					this.visitorList.push(newVisitor);
					this.selectedVisitorIndex = this.visitorList.length - 1;
				}
				
				// 将选择的访客信息填入表单
				this.visitorName = newVisitor.visitorName;
				this.visitorPhone = newVisitor.visitorPhone;
				this.visitorIdCard = newVisitor.visitorIdCard;
				
				// 保存到本地存储
				this.saveVisitorList();
				
				uni.showToast({
					title: '访客信息已保存',
					icon: 'success'
				});
				
				// 关闭弹窗
				this.closeAddVisitorPopup();
				
				// 如果处于管理模式，退出管理模式
				if (this.isManagingVisitors) {
					this.isManagingVisitors = false;
				}
			},
			
			// 验证访客表单
			validateVisitorForm() {
				if (!this.newVisitor.name) {
					uni.showToast({
						title: '请输入访客姓名',
						icon: 'none'
					});
					return false;
				}
				
				if (!this.newVisitor.phone) {
					uni.showToast({
						title: '请输入手机号码',
						icon: 'none'
					});
					return false;
				}
				
				if (!/^\d{11}$/.test(this.newVisitor.phone)) {
					uni.showToast({
						title: '请输入11位手机号码',
						icon: 'none'
					});
					return false;
				}
				
				if (!this.newVisitor.idCard) {
					uni.showToast({
						title: '请输入身份证号',
						icon: 'none'
					});
					return false;
				}
				
				if (!/^\d+$/.test(this.newVisitor.idCard) || this.newVisitor.idCard.length < 1) {
					uni.showToast({
						title: '请输入至少一位数字的身份证号',
						icon: 'none'
					});
					return false;
				}
				
				return true;
			},
			
			// 保存访客列表到本地存储
			saveVisitorList() {
				try {
					uni.setStorageSync('visitorList', this.visitorList);
					console.log('访客列表已保存到本地存储');
				} catch (e) {
					console.error('保存访客列表失败:', e);
				}
			},
			
			// 显示访客管理
			showVisitorManager() {
				// 检查是否有访客
				if (!this.visitorList || this.visitorList.length === 0) {
					uni.showToast({
						title: '请先添加访客',
						icon: 'none',
						duration: 2000
					});
					return;
				}
				
				// 切换管理模式
				this.isManagingVisitors = !this.isManagingVisitors;
				
				if (this.isManagingVisitors) {
					uni.showToast({
						title: '点击访客右上角删除按钮可删除访客',
						icon: 'none',
						duration: 2500
					});
				}
			},
			
			// 删除访客
			deleteVisitor(index) {
				if (index >= 0 && index < this.visitorList.length) {
					const visitorName = this.visitorList[index].visitorName;
					
					uni.showModal({
						title: '确认删除',
						content: `确定要删除访客"${visitorName}"吗？`,
						success: (res) => {
							if (res.confirm) {
								// 删除访客
								this.visitorList.splice(index, 1);
								
								// 如果删除的是当前选中的访客，清空表单
								if (this.selectedVisitorIndex === index) {
									this.selectedVisitorIndex = -1;
									this.visitorName = '';
									this.visitorPhone = '';
									this.visitorIdCard = '';
								} else if (this.selectedVisitorIndex > index) {
									// 如果删除的访客在选中访客之前，需要调整选中索引
									this.selectedVisitorIndex--;
								}
								
								// 保存到本地存储
								this.saveVisitorList();
								
								uni.showToast({
									title: '访客已删除',
									icon: 'success'
								});
								
								// 如果删除后没有访客了，退出管理模式
								if (this.visitorList.length === 0) {
									this.isManagingVisitors = false;
									uni.showToast({
										title: '访客列表已清空',
										icon: 'none',
										duration: 1500
									});
								}
							}
						}
					});
				}
			},
			
			// 复选框变化
			onCheckboxChange(e) {
				this.saveVisitor = e.detail.value.includes('save');
			},
			
			// 获取用户信息
			getUserInfo() {
				// 检查多种存储位置获取用户信息
				const userInfo = uni.getStorageSync('userInfo');
				const token = uni.getStorageSync('token');

				console.log('存储的用户信息:', userInfo);
				console.log('存储的token:', token);

				if (userInfo && userInfo.id) {
					console.log('从userInfo获取到用户ID:', userInfo.id);
					this.userId = userInfo.id;
					return;
				}

				// 尝试从全局变量获取
				if (getApp().globalData && getApp().globalData.userInfo && getApp().globalData.userInfo.id) {
					console.log('从globalData获取到用户ID:', getApp().globalData.userInfo.id);
					this.userId = getApp().globalData.userInfo.id;
					return;
				}

				// 如果有token但没有用户信息，尝试从服务器获取
				if (token) {
					console.log('发现token，尝试从服务器获取用户信息');
					// 调用用户信息API获取当前用户ID
					api.user.getUserInfo()
						.then(res => {
							if (res.code === 200 && res.data) {
								console.log('从API获取到用户ID:', res.data.id);
								this.userId = res.data.id;
								// 缓存用户信息 - 使用JSON.stringify确保类型一致性
								uni.setStorageSync('userInfo', JSON.stringify(res.data));
							} else {
								console.error('获取用户信息失败:', res);
								this.handleNotLoggedIn();
							}
						})
						.catch(err => {
							console.error('获取用户信息API调用失败:', err);
							this.handleNotLoggedIn();
						});
					return;
				}

				console.log('未找到用户ID，用户未登录');
				this.handleNotLoggedIn();
			},
			
			// 处理未登录状态
			handleNotLoggedIn() {
				uni.showModal({
					title: '提示',
					content: '请先登录后再预约门票',
					showCancel: false,
					success: () => {
						uni.navigateTo({
							url: '/pages/login/login'
						});
					}
				});
			},

			// 获取门票详情
			getTicketDetail() {
				this.isLoading = true;
				this.hasError = false;

				// 使用tickets API获取门票详情
				api.tickets.getTicketDetail(this.ticketId)
					.then(res => {
						console.log('门票详情数据:', res);
						if (res.code === 200 && res.data) {
							this.ticketInfo = res.data;
							// 设置最大购买数量
							this.maxQuantity = Math.min(
								this.ticketInfo.stock,
								this.ticketInfo.daily_limit
							);
						} else {
							this.hasError = true;
							this.errorMsg = res.message || '获取门票详情失败';
							uni.showToast({
								title: this.errorMsg,
								icon: 'none'
							});
						}
					})
					.catch(err => {
						console.error('请求门票详情失败:', err);
						this.hasError = true;
						this.errorMsg = '网络请求失败，请检查网络连接';
						uni.showToast({
							title: this.errorMsg,
							icon: 'none'
						});
					})
					.finally(() => {
						this.isLoading = false;
				});
			},

			// 格式化价格
			formatPrice(price) {
				if (!price) return '0.00';
				return parseFloat(price).toFixed(2);
			},

			// 减少数量
			decreaseQuantity() {
				if (this.quantity > 1) {
					this.quantity--;
				}
			},

			// 增加数量
			increaseQuantity() {
				if (this.quantity < this.maxQuantity) {
					this.quantity++;
				}
			},

			// 日期选择器变化处理
			onDateChange(e) {
				this.visitDate = e.detail.value;
			},

			// 提交订单
			async submitOrder() {
				if (!this.canSubmit || this.isSubmitting) return;

				// 检查用户是否登录
				if (!this.userId) {
					console.log('提交订单时检测到未登录');
					uni.showModal({
						title: '提示',
						content: '请先登录后再预约门票',
						showCancel: false,
						success: () => {
							uni.navigateTo({
								url: '/pages/login/login'
							});
						}
					});
					return;
				}

				console.log('准备提交门票订单，用户ID:', this.userId);

				// 表单验证
				if (!this.validateForm()) {
					return;
				}
				
				// 如果选择保存访客信息并且没有选中现有访客
				if (this.saveVisitor && this.selectedVisitorIndex === -1) {
					this.saveCurrentVisitor();
				}

				this.isSubmitting = true;

				try {
					// 构建预约数据
					const reserveData = {
						ticketId: parseInt(this.ticketId),
						userId: parseInt(this.userId),
						quantity: parseInt(this.quantity),
						totalPrice: this.totalPrice,
						visitDate: this.visitDate,
						visitorName: this.visitorName.trim(),
						visitorPhone: this.visitorPhone.trim(),
						visitorIdCard: this.visitorIdCard.trim()
					};

					// 打印请求参数，用于调试
					console.log('门票预约请求参数:', JSON.stringify(reserveData));

					// 调用门票订单API
					const res = await api.tickets.createTicketOrder(reserveData);
					console.log('门票预约接口返回结果:', res);

					if (res.code === 200 && res.data) {
						// 预约成功，跳转到支付页面
						uni.showToast({
							title: '预约成功',
							icon: 'success',
							duration: 2000
						});

						setTimeout(() => {
							uni.navigateTo({
								url: `/pages/index/booking/payment?orderNo=${res.data.orderNo}&totalPrice=${res.data.totalPrice}`,
								fail: (err) => {
									console.error('跳转支付页面失败:', err);
									uni.showToast({
										title: '跳转支付页面失败',
										icon: 'none'
									});
								}
							});
						}, 1500);
					} else {
						throw new Error(res.message || '预约失败');
					}
				} catch (error) {
					console.error('预约失败:', error);
					uni.showToast({
						title: error.message || '预约失败，请重试',
						icon: 'none',
						duration: 3000
					});
				} finally {
					this.isSubmitting = false;
				}
			},

			// 表单验证
			validateForm() {
				if (!this.visitDate) {
					uni.showToast({
						title: '请选择参观日期',
						icon: 'none'
					});
					return false;
				}

				if (!this.visitorName) {
					uni.showToast({
						title: '请输入访客姓名',
						icon: 'none'
					});
					return false;
				}

				if (!/^\d{11}$/.test(this.visitorPhone)) {
					uni.showToast({
						title: '请输入11位手机号码',
						icon: 'none'
					});
					return false;
				}

				if (!/^\d+$/.test(this.visitorIdCard) || this.visitorIdCard.length < 1) {
					uni.showToast({
						title: '请输入至少一位数字的身份证号',
						icon: 'none'
					});
					return false;
				}

				return true;
			},

			// 保存当前访客信息
			saveCurrentVisitor() {
				// 验证访客信息完整性
				if (!this.visitorName || !this.visitorPhone || !this.visitorIdCard) {
					console.log('访客信息不完整，无法保存');
					return false;
				}
				
				try {
					// 创建新访客对象
					const newVisitor = {
						visitorName: this.visitorName.trim(),
						visitorPhone: this.visitorPhone.trim(),
						visitorIdCard: this.visitorIdCard.trim(),
						createTime: new Date().toISOString()
					};
					
					// 检查是否有重复，根据手机号和身份证号
					const existIndex = this.visitorList.findIndex(
						v => v.visitorPhone === newVisitor.visitorPhone || v.visitorIdCard === newVisitor.visitorIdCard
					);
					
					if (existIndex >= 0) {
						// 更新现有访客信息
						this.visitorList[existIndex] = newVisitor;
						this.selectedVisitorIndex = existIndex;
						console.log('更新现有访客信息:', newVisitor);
					} else {
						// 添加新访客
						this.visitorList.push(newVisitor);
						this.selectedVisitorIndex = this.visitorList.length - 1;
						console.log('添加新访客信息:', newVisitor);
					}
					
					// 保存到本地存储
					this.saveVisitorList();
					
					console.log('访客信息已保存到本地存储');
					
					// 显示保存成功提示
					uni.showToast({
						title: '访客信息已保存',
						icon: 'success',
						duration: 1500
					});
					
					return true;
				} catch (error) {
					console.error('保存访客信息失败:', error);
					uni.showToast({
						title: '保存访客信息失败',
						icon: 'none',
						duration: 2000
					});
					return false;
				}
			},

			// 返回上一页
			goBack() {
				uni.navigateBack({
					delta: 1,
					success: () => {
						console.log('返回上一页');
					},
					fail: () => {
						// 如果没有上一页，则返回首页
						uni.switchTab({
							url: '/pages/index/index'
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
	$text-main: #333333;
	$text-secondary: #666666;
	$text-hint: #999999;
	$bg-main: #FFFFFF;
	$bg-card: #F9FCFF;
	$border: #EEEEEE;

	.confirm-container {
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
				color: #fff;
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
				color: rgba(255,255,255,0.9);
				font-weight: 400;
				text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.1);
			}
		}
	}

	.loading-container,
	.error-container {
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

	.loading-text,
	.error-text {
		margin-top: 30rpx;
		font-size: 28rpx;
		color: #666;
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
	}

	.ticket-detail {
		margin: 30rpx;

		.ticket-card {
			background: $bg-card;
			border-radius: 20rpx;
			box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.08);
			margin-bottom: 30rpx;
			overflow: hidden;
			position: relative;
			transition: all 0.3s ease;

			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 4rpx;
				background: linear-gradient(to right, $primary, $accent);
			}

			&:active {
				transform: translateY(2rpx);
				box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.05);
			}

			.ticket-header {
				padding: 30rpx;
				display: flex;
				justify-content: space-between;
				align-items: center;
				border-bottom: 1px dashed rgba(0, 0, 0, 0.1);
				position: relative;

				&::after {
					content: '';
					position: absolute;
					bottom: -1px;
					left: 0;
					right: 0;
					height: 1px;
					background: linear-gradient(to right, transparent, rgba(0, 0, 0, 0.1), transparent);
				}

				.ticket-name {
					font-size: 36rpx;
					font-weight: 600;
					color: #333;
					position: relative;
					padding-left: 20rpx;

					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 4rpx;
						height: 32rpx;
						background: linear-gradient(to bottom, $primary, $accent);
						border-radius: 2rpx;
					}
				}

				.ticket-status {
					font-size: 24rpx;
					padding: 6rpx 16rpx;
					border-radius: 20rpx;
					transition: all 0.3s ease;

					&.status-active {
						background-color: rgba(30, 200, 161, 0.15);
						color: $teal;
						box-shadow: 0 2rpx 8rpx rgba(0, 172, 193, 0.2);
					}

					&.status-inactive {
						background-color: rgba(244, 67, 54, 0.15);
						color: $error;
						box-shadow: 0 2rpx 8rpx rgba(244, 67, 54, 0.2);
					}
				}
			}

			.ticket-content {
				padding: 30rpx;

				.ticket-desc {
					font-size: 28rpx;
					color: #666;
					line-height: 1.6;
					margin-bottom: 30rpx;
					position: relative;
					padding-left: 20rpx;

					&::before {
						content: '"';
						position: absolute;
						left: 0;
						top: -10rpx;
						font-size: 40rpx;
						color: rgba(30, 136, 229, 0.15);
						font-family: serif;
					}
				}

				.ticket-meta {
					display: flex;
					align-items: center;
					flex-wrap: wrap;
					gap: 20rpx;

					.price {
						margin-right: 40rpx;
						display: flex;
						align-items: flex-end;
						position: relative;

						&::after {
							content: '';
							position: absolute;
							bottom: -4rpx;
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
							font-size: 42rpx;
							color: $accent;
							font-weight: 700;
							line-height: 1;
						}
					}

					.stock,
					.limit {
						display: flex;
						align-items: center;
						font-size: 24rpx;
						color: $primary;
						background: rgba(30, 136, 229, 0.05);
						padding: 8rpx 16rpx;
						border-radius: 20rpx;
						transition: all 0.3s ease;

						&:active {
							transform: scale(0.95);
						}

						uni-icons {
							margin-right: 6rpx;
						}

						text {
							margin-left: 6rpx;
						}
					}
				}
			}
		}

		.order-info,
		.usage-info {
			background: $bg-card;
			border-radius: 20rpx;
			padding: 30rpx;
			margin-bottom: 30rpx;
			box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.08);
			position: relative;
			overflow: hidden;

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
				margin-bottom: 30rpx;
				position: relative;
				padding-left: 20rpx;
				display: flex;
				align-items: center;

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

				&::after {
					content: '';
					position: absolute;
					bottom: -10rpx;
					left: 20rpx;
					right: 0;
					height: 2rpx;
					background: linear-gradient(to right, rgba(30, 136, 229, 0.2), transparent);
				}
			}

			.info-item {
				display: flex;
				justify-content: space-between;
				align-items: center;
				margin-bottom: 20rpx;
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

				.quantity-control {
					display: flex;
					align-items: center;
					background: $bg-main;
					padding: 4rpx;
					border-radius: 30rpx;
					box-shadow: inset 0 2rpx 4rpx rgba(0, 0, 0, 0.05);

					.quantity-btn {
						width: 60rpx;
						height: 60rpx;
						background: $bg-card;
						border-radius: 30rpx;
						display: flex;
						align-items: center;
						justify-content: center;
						font-size: 36rpx;
						color: $primary;
						transition: all 0.3s ease;
						box-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.05);

						&.disabled {
							opacity: 0.5;
							pointer-events: none;
							background: #E1F5FE;
						}

						&:active {
							transform: scale(0.9);
							box-shadow: 0 1rpx 2rpx rgba(0, 0, 0, 0.05);
						}
					}

					.quantity-input {
						width: 80rpx;
						height: 60rpx;
						text-align: center;
						font-size: 32rpx;
						color: $text-main;
						margin: 0 20rpx;
						background: transparent;
					}
				}

				.total-price {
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
						font-size: 42rpx;
						color: $accent;
						font-weight: 700;
						line-height: 1;
					}
				}
			}

			.info-list {
				.info-item {
					display: flex;
					align-items: center;
					margin-bottom: 20rpx;
					padding: 16rpx;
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

					uni-icons {
						margin-right: 12rpx;
						color: $primary;
					}

					text {
						font-size: 26rpx;
						color: $text-secondary;
					}
				}
			}
		}

		.visitor-info {
			background: $bg-card;
			border-radius: 20rpx;
			padding: 30rpx;
			margin-bottom: 30rpx;
			box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.08);
			position: relative;
			overflow: hidden;

			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 4rpx;
				background: linear-gradient(to right, $primary, $accent);
			}
			
			// 访客选择器样式
			.visitor-selector {
				margin-bottom: 30rpx;
				background-color: rgba(30, 136, 229, 0.03);
				border-radius: 16rpx;
				padding: 20rpx;
				
				.selector-header {
					display: flex;
					justify-content: space-between;
					align-items: center;
					margin-bottom: 15rpx;
					
					.selector-title {
						font-size: 28rpx;
						color: $primary;
						font-weight: 500;
						position: relative;
						padding-left: 20rpx;
						
						&::before {
							content: '';
							position: absolute;
							left: 0;
							top: 50%;
							transform: translateY(-50%);
							width: 4rpx;
							height: 24rpx;
							background: $accent;
							border-radius: 2rpx;
						}
					}
					
					.selector-actions {
						display: flex;
						align-items: center;
						
						.action-btn {
							display: flex;
							align-items: center;
							padding: 6rpx 16rpx;
							font-size: 24rpx;
							color: $primary;
							background: rgba(30,136,229,0.12);
							border-radius: 20rpx;
							transition: all 0.3s ease;
							
							uni-icons {
								margin-right: 6rpx;
								color: $primary;
							}
							
							&:active {
								transform: scale(0.95);
								background: rgba(30,136,229,0.20);
							}
						}
					}
				}
				
				.visitor-list {
					display: flex;
					white-space: nowrap;
					margin: 10rpx 0;
					
					.visitor-item {
						display: inline-flex;
						flex-direction: column;
						align-items: center;
						justify-content: center;
						padding: 16rpx 12rpx;
						margin-right: 20rpx;
						background: $bg-main;
						border-radius: 12rpx;
						box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
						position: relative;
						transition: all 0.3s ease;
						width: 120rpx;
						box-sizing: border-box;
						border: 1px solid $primary;
						
						&.active {
							border: 2px solid $accent;
							background-color: rgba(255, 160, 0, 0.08);
							transform: translateY(-4rpx);
						}
						
						&:active {
							transform: scale(0.95);
						}
						
						&.add-new {
							background: rgba(30, 136, 229, 0.05);
							
							.add-icon {
								width: 50rpx;
								height: 50rpx;
								background: rgba(30, 136, 229, 0.1);
								border-radius: 50%;
								display: flex;
								align-items: center;
								justify-content: center;
								font-size: 36rpx;
								color: $primary;
								margin-bottom: 10rpx;
							}
							
							text {
								font-size: 24rpx;
								color: $primary;
							}
						}
						
						.visitor-avatar {
							width: 70rpx;
							height: 70rpx;
							background: linear-gradient(135deg, $primary, $teal);
							color: #fff;
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							font-size: 30rpx;
							margin-bottom: 10rpx;
						}
						
						.visitor-name {
							font-size: 24rpx;
							color: $text-main;
							width: 100%;
							text-overflow: ellipsis;
							overflow: hidden;
							white-space: nowrap;
							text-align: center;
						}
						
						.visitor-check {
							position: absolute;
							top: 0;
							right: 0;
							width: 24rpx;
							height: 24rpx;
							background: $accent;
							display: flex;
							align-items: center;
							justify-content: center;
							border-radius: 50%;
						}
						
						.visitor-delete {
							position: absolute;
							top: -6rpx;
							right: -6rpx;
							width: 28rpx;
							height: 28rpx;
							background: #ff4757;
							display: flex;
							align-items: center;
							justify-content: center;
							border-radius: 50%;
							box-shadow: 0 2rpx 4rpx rgba(255, 71, 87, 0.4);
							z-index: 10;
							animation: shake 0.5s ease-in-out;
							
							&:active {
								transform: scale(0.9);
								background: #ff3742;
							}
						}
					}
				}
			}

			.form-item {
				display: flex;
				align-items: center;
				margin-bottom: 30rpx;
				padding: 10rpx 0;
				transition: all 0.3s ease;

				&:last-child {
					margin-bottom: 0;
				}

				&:hover {
					transform: translateX(4rpx);
				}

				.label {
					width: 160rpx;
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

				.input-field, .picker-value {
					flex: 1;
					height: 80rpx;
					background: $bg-main;
					border-radius: 12rpx;
					padding: 0 24rpx;
					font-size: 28rpx;
					color: $text-main;
					transition: all 0.3s ease;
					box-shadow: 0 2rpx 10rpx rgba(30, 136, 229, 0.1);

					&:focus, &:active {
						box-shadow: 0 4rpx 15rpx rgba(30, 136, 229, 0.2);
					}
				}
			}
			
			// 保存访客信息复选框
			.save-visitor {
				margin-top: 30rpx;
				padding-top: 20rpx;
				border-top: 1px dashed $border;
				
				.save-checkbox {
					display: flex;
					align-items: center;
					font-size: 26rpx;
					color: $text-secondary;
					
					checkbox {
						transform: scale(0.8);
						margin-right: 8rpx;
						accent-color: $primary;
					}
					
					text {
						margin-left: 4rpx;
					}
				}
			}
		}

		.bottom-bar {
			position: fixed;
			left: 0;
			right: 0;
			bottom: 0;
			height: 120rpx;
			background: rgba(255,255,255,0.95);
			backdrop-filter: blur(10px);
			-webkit-backdrop-filter: blur(10px);
			display: flex;
			align-items: center;
			justify-content: flex-end;
			padding: 0 40rpx;
			box-shadow: 0 -4rpx 16rpx rgba(30, 136, 229, 0.08);
			z-index: 100;

			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				height: 1px;
				background: linear-gradient(to right, transparent, rgba(0, 0, 0, 0.1), transparent);
			}

			.price-info {
				margin-right: auto;
				display: flex;
				align-items: baseline;

				text {
					font-size: 28rpx;
					color: $text-secondary;
				}

				.total-price {
					display: flex;
					align-items: baseline;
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

					.currency, .amount {
						font-size: 26rpx;
						color: $accent;
						font-weight: 600;
						margin-right: 4rpx;
					}
				}
			}

			.submit-btn {
				background: linear-gradient(135deg, $primary, $accent);
				color: #fff;
				font-size: 32rpx;
				font-weight: 500;
				padding: 0 60rpx;
				height: 80rpx;
				line-height: 80rpx;
				border-radius: 40rpx;
				box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.25);
				transition: all 0.3s ease;
				position: relative;
				overflow: hidden;

				&::before {
					content: '';
					position: absolute;
					top: 0;
					left: 0;
					right: 0;
					bottom: 0;
					background: linear-gradient(135deg, rgba(255, 255, 255, 0.2), transparent);
					opacity: 0;
					transition: opacity 0.3s ease;
				}

				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 6rpx rgba(30, 136, 229, 0.15);

					&::before {
						opacity: 1;
					}
				}

				&[disabled] {
					background: linear-gradient(135deg, #B0BEC5, #90A4AE);
					box-shadow: none;

					&::before {
						display: none;
					}
				}
			}
		}
	}

	.bottom-decoration {
		position: fixed;
		bottom: 0;
		left: 0;
		width: 100%;
		height: 120rpx;
		overflow: hidden;
		pointer-events: none;
		z-index: 90;

		.deco-pattern {
			position: absolute;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 60rpx;
			background-image:
				radial-gradient(circle at center, $primary 2px, transparent 2px),
				radial-gradient(circle at center, $accent 2px, transparent 2px);
			background-size: 24rpx 24rpx;
			background-position: 0 0, 12rpx 12rpx;
			opacity: 0.15;
			animation: patternMove 20s linear infinite;
		}

		&::after {
			content: '';
			position: absolute;
			bottom: 0;
			left: 0;
			width: 100%;
			height: 100%;
			background: linear-gradient(to top, #F9FCFF 0%, #E1F5FE 100%);
		}
	}

	// 弹出层样式
	.popup-mask {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 999;
		transition: all 0.3s;
	}
	
	.popup-container {
		position: fixed;
		left: 0;
		right: 0;
		bottom: 0;
		z-index: 1000;
		animation: slideUp 0.3s ease-out;
	}
	
	@keyframes slideUp {
		from {
			transform: translateY(100%);
		}
		to {
			transform: translateY(0);
		}
	}
	
	.popup-content {
		background-color: #fff;
		border-top-left-radius: 30rpx;
		border-top-right-radius: 30rpx;
		padding: 40rpx;
		box-shadow: 0 -4rpx 16rpx rgba(0, 0, 0, 0.1);
	}
	
	.popup-header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		margin-bottom: 40rpx;
		position: relative;
		padding-bottom: 20rpx;
		
		&::after {
			content: '';
			position: absolute;
			left: -40rpx;
			right: -40rpx;
			bottom: 0;
			height: 1px;
			background: linear-gradient(to right, transparent, rgba(30, 136, 229, 0.1), transparent);
		}
		
		.popup-title {
			font-size: 36rpx;
			font-weight: 600;
			color: $primary;
		}
		
		.popup-close {
			width: 60rpx;
			height: 60rpx;
			display: flex;
			align-items: center;
			justify-content: center;
			border-radius: 50%;
			transition: all 0.3s ease;
			
			&:active {
				background-color: rgba(0, 0, 0, 0.05);
				transform: scale(0.9);
			}
		}
	}
	
	.popup-body {
		margin-bottom: 40rpx;
		
		.popup-form-item {
			margin-bottom: 30rpx;
			
			.popup-form-label {
				display: block;
				font-size: 28rpx;
				color: $text-secondary;
				margin-bottom: 10rpx;
				position: relative;
				padding-left: 16rpx;
				
				&::before {
					content: '';
					position: absolute;
					left: 0;
					top: 50%;
					transform: translateY(-50%);
					width: 4rpx;
					height: 20rpx;
					background: $primary;
					border-radius: 2rpx;
				}
			}
			
			.popup-input {
				width: 100%;
				height: 80rpx;
				background: $bg-main;
				border-radius: 12rpx;
				padding: 0 24rpx;
				font-size: 28rpx;
				color: $text-main;
				box-sizing: border-box;
			}
		}
		
		.popup-form-tips {
			padding: 10rpx 20rpx;
			background-color: rgba(30, 136, 229, 0.05);
			border-radius: 10rpx;
			
			text {
				font-size: 24rpx;
				color: $text-hint;
				line-height: 1.6;
			}
		}
	}
	
	.popup-footer {
		display: flex;
		justify-content: space-between;
		
		.popup-btn {
			flex: 1;
			height: 80rpx;
			line-height: 80rpx;
			text-align: center;
			border-radius: 40rpx;
			font-size: 30rpx;
			transition: all 0.3s ease;
			
			&.popup-cancel {
				margin-right: 20rpx;
				background-color: #E1F5FE;
				color: $primary;
				
				&:active {
					background-color: #d3e9ff;
				}
			}
			
			&.popup-confirm {
				background: linear-gradient(135deg, $primary, $accent);
				color: #fff;
				box-shadow: 0 6rpx 12rpx rgba(30, 136, 229, 0.15);
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 6rpx rgba(30, 136, 229, 0.075);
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

	@keyframes shake {
		0%, 100% {
			transform: translateX(0);
		}
		25% {
			transform: translateX(-2rpx);
		}
		75% {
			transform: translateX(2rpx);
		}
	}

	.picker-value {
		color: $text-hint;
		padding-top: 0;
		display: flex;
		align-items: center;
		height: 80rpx;
	}
	.picker-value.has-value {
		color: $text-main;
	}
</style>