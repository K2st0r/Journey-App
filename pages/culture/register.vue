<template>
	<view class="register-page">
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="22" color="#FFFFFF"></uni-icons>
			</view>
			<text class="title">活动报名</text>
		</view>
		
		<!-- 活动信息摘要 -->
		<view class="activity-summary">
			<view class="activity-name">{{ activityName }}</view>
			<view class="activity-fee" v-if="activityFee > 0">¥{{ activityFee }}/人</view>
			<view class="activity-fee" v-else>免费</view>
		</view>
		
		<!-- 报名表单 -->
		<view class="form-container">
			<view class="form-group">
				<view class="form-title">基本信息</view>
				
				<view class="form-item">
					<text class="form-label">姓名</text>
					<input class="form-input" type="text" v-model="form.name" placeholder="请输入真实姓名" />
				</view>
				
				<view class="form-item">
					<text class="form-label">联系电话</text>
					<input class="form-input" type="number" v-model="form.phone" placeholder="请输入手机号码" maxlength="11" @blur="isValidPhone(form.phone)" />
					<text v-if="errors.phone" class="error-tip">{{ errors.phone }}</text>
				</view>
				
				<view class="form-item">
					<text class="form-label">身份证号</text>
					<input class="form-input" type="idcard" v-model="form.idCard" placeholder="请输入身份证号" maxlength="18" @blur="isValidIdCard(form.idCard)" />
					<text v-if="errors.idCard" class="error-tip">{{ errors.idCard }}</text>
				</view>
				
				<view class="form-item">
					<text class="form-label">邮箱</text>
					<input class="form-input" type="text" v-model="form.email" placeholder="用于接收确认信息（选填）" />
				</view>
			</view>
			
			<view class="form-group">
				<view class="form-title">参与信息</view>
				
				<view class="form-item">
					<text class="form-label">参与人数</text>
					<view class="number-stepper">
						<view class="step-btn minus" @tap="decreaseCount">-</view>
						<text class="step-number">{{ form.count }}</text>
						<view class="step-btn plus" @tap="increaseCount">+</view>
					</view>
				</view>
				
				<view class="form-item date-picker">
					<text class="form-label">参与日期</text>
					<picker mode="date" :value="form.date" @change="dateChange" 
						:start="activityDateStart || '2023-10-01'" 
						:end="activityDateEnd || '2023-12-31'">
						<view class="picker-value">
							<text>{{ form.date || '请选择日期' }}</text>
							<uni-icons type="right" size="16" color="#999"></uni-icons>
						</view>
					</picker>
					<view class="date-hint" v-if="activityDateStart && activityDateEnd">
						<text>可选日期: {{ activityDateStart }} 至 {{ activityDateEnd }}</text>
					</view>
				</view>
				
				<view class="form-item">
					<text class="form-label">备注信息</text>
					<textarea class="form-textarea" v-model="form.remark" placeholder="有特殊需求请在此说明，如饮食禁忌等" />
				</view>
			</view>
			
			<!-- 活动协议 -->
			<view class="agreement-section">
				<checkbox-group @change="checkboxChange">
					<label class="agreement-label">
						<checkbox :checked="form.agreement" color="#1E88E5" style="transform:scale(0.8)" />
						<text class="agreement-text">我已阅读并同意</text>
						<text class="agreement-link" @tap="showAgreement">《活动参与协议》</text>
					</label>
				</checkbox-group>
			</view>
		</view>
		
		<!-- 费用明细 -->
		<view class="fee-detail" v-if="activityFee > 0">
			<view class="fee-title">费用明细</view>
			<view class="fee-item">
				<text class="fee-label">活动门票</text>
				<text class="fee-value">¥{{ activityFee }} × {{ form.count }}人</text>
			</view>
			<view class="fee-divider"></view>
			<view class="fee-total">
				<text class="total-label">合计</text>
				<text class="total-value">¥{{ totalFee }}</text>
			</view>
		</view>
		
		<!-- 底部按钮 -->
		<view class="bottom-bar">
			<view class="price-info" v-if="activityFee > 0">
				<text class="price-label">合计:</text>
				<text class="price-value">¥{{ totalFee }}</text>
			</view>
			<button class="submit-btn" @tap="submitForm" :disabled="!formValid">提交报名</button>
		</view>
		
		<!-- 活动协议弹窗 -->
		<view class="agreement-popup" v-if="showAgreementPopup">
			<view class="popup-mask" @tap="hideAgreement"></view>
			<view class="popup-content">
				<view class="popup-header">
					<text class="popup-title">活动参与协议</text>
					<view class="close-btn" @tap="hideAgreement">×</view>
				</view>
				<scroll-view class="popup-body" scroll-y="true">
					<view class="agreement-content">
						<view class="agreement-section-title">一、活动责任声明</view>
						<view class="agreement-text">
							<text>1. 参与者应确保自身身体状况良好，适合参加本次活动。</text>
							<text>2. 参与者自愿参加本次活动，并对自身安全负责。</text>
							<text>3. 活动中，参与者应遵守工作人员指引，注意安全。</text>
							<text>4. 未成年人需在监护人陪同下参加活动。</text>
						</view>
						
						<view class="agreement-section-title">二、退款与变更政策</view>
						<view class="agreement-text">
							<text>1. 活动开始前48小时内取消，将收取50%的取消费用。</text>
							<text>2. 活动开始前24小时内取消，将收取100%的取消费用。</text>
							<text>3. 因天气等不可抗力因素导致活动取消，可全额退款或改期。</text>
							<text>4. 更改预订日期需提前48小时通知，且仅限一次更改机会。</text>
						</view>
						
						<view class="agreement-section-title">三、隐私政策</view>
						<view class="agreement-text">
							<text>1. 报名时提供的个人信息仅用于活动联络和安全保障。</text>
							<text>2. 活动中可能进行拍照或录像，用于活动宣传，参与者默认同意此项安排。</text>
							<text>3. 如不希望出现在宣传材料中，请提前告知工作人员。</text>
						</view>
						
						<view class="agreement-section-title">四、知识产权</view>
						<view class="agreement-text">
							<text>1. 活动中提供的材料版权归组织方所有，参与者不得用于商业目的。</text>
							<text>2. 参与者在活动中创作的作品，其著作权归参与者所有，但组织方有权用于活动宣传。</text>
						</view>
					</view>
				</scroll-view>
				<view class="popup-footer">
					<button class="agree-btn" @tap="agreeTerms">同意并继续</button>
				</view>
			</view>
		</view>
		
		<!-- 报名成功弹窗 -->
		<view class="success-popup" v-if="showSuccessPopup">
			<view class="success-content">
				<image class="success-icon" src="/static/success.png" mode="aspectFit"></image>
				<view class="success-title">报名成功</view>
				<view class="success-message">您已成功报名活动，请保持手机畅通</view>
				<view class="success-code">
					<text>报名编号：{{ bookingCode }}</text>
				</view>
				<view class="success-btns">
					<button class="view-btn" @tap="viewOrderDetail">查看订单</button>
					<button class="return-btn" @tap="returnToHome">返回首页</button>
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
			statusBarHeight: 0,
			activityId: null,
			activityName: '晋祠古建筑探访活动',
			activityFee: 60,
			showAgreementPopup: false,
			showSuccessPopup: false,
			bookingCode: '',
			activityDateStart: '',
			activityDateEnd: '',
			form: {
				name: '',
				phone: '',
				idCard: '',
				email: '',
				count: 1,
				date: '',
				remark: '',
				agreement: false
			},
			errors: {
				phone: '',
				idCard: ''
			}
		}
	},
	computed: {
		// 计算总费用
		totalFee() {
			return (this.activityFee * this.form.count).toFixed(2);
		},
		
		// 表单是否有效
		formValid() {
			return this.form.name && 
				this.form.phone && 
				this.isValidPhone(this.form.phone) && 
				this.form.idCard && 
				this.isValidIdCard(this.form.idCard) && 
				this.form.date && 
				this.form.agreement;
		}
	},
	onLoad(options) {
		this.statusBarHeight = uni.getSystemInfoSync().statusBarHeight;
		
		// 获取活动信息
		if (options.id) {
			this.activityId = parseInt(options.id);
			console.log('活动ID:', this.activityId);
			// 获取活动详情
			this.loadActivityInfo(this.activityId).then(() => {
				// 活动信息加载完成后，设置初始日期值
				// 如果活动已经开始，使用当前日期（加1天）
				// 如果活动还未开始，使用活动开始日期
				if (this.activityDateStart) {
					const now = new Date();
					const startDate = new Date(this.activityDateStart);
					
					if (now >= startDate) {
						// 活动已开始，设置为明天
						const tomorrow = new Date();
						tomorrow.setDate(tomorrow.getDate() + 1);
						this.form.date = this.formatDate(tomorrow);
					} else {
						// 活动未开始，使用开始日期
						this.form.date = this.activityDateStart;
					}
				} else {
					// 未获取到活动开始日期，默认设置为明天
					const tomorrow = new Date();
					tomorrow.setDate(tomorrow.getDate() + 1);
					this.form.date = this.formatDate(tomorrow);
				}
			});
		}
	},
	methods: {
		goBack() {
			uni.navigateBack();
		},
		
		// 增加参与人数
		increaseCount() {
			if (this.form.count < 10) {
				this.form.count++;
			} else {
				uni.showToast({
					title: '每次最多可报名10人',
					icon: 'none'
				});
			}
		},
		
		// 减少参与人数
		decreaseCount() {
			if (this.form.count > 1) {
				this.form.count--;
			}
		},
		
		// 日期选择器变化
		dateChange(e) {
			this.form.date = e.detail.value;
		},
		
		// 协议勾选变化
		checkboxChange(e) {
			this.form.agreement = e.detail.value.length > 0;
		},
		
		// 显示协议弹窗
		showAgreement() {
			this.showAgreementPopup = true;
		},
		
		// 隐藏协议弹窗
		hideAgreement() {
			this.showAgreementPopup = false;
		},
		
		// 同意协议
		agreeTerms() {
			this.form.agreement = true;
			this.hideAgreement();
		},
		
		// 格式化日期
		formatDate(date) {
			const year = date.getFullYear();
			const month = (date.getMonth() + 1).toString().padStart(2, '0');
			const day = date.getDate().toString().padStart(2, '0');
			return `${year}-${month}-${day}`;
		},
		
		// 加载活动信息
		async loadActivityInfo(id) {
			try {
				const res = await api.activities.getActivityDetail(id);
				if (res.code === 200 && res.data) {
					const activityData = res.data.activity;
					this.activityName = activityData.name;
					this.activityFee = activityData.price || 0;
					
					// 获取活动的开始和结束日期
					this.activityDateStart = activityData.dateStart || '';
					this.activityDateEnd = activityData.dateEnd || '';
					
					console.log('加载活动信息成功:', {
						name: this.activityName, 
						fee: this.activityFee,
						dateStart: this.activityDateStart,
						dateEnd: this.activityDateEnd
					});
				} else {
					console.error('获取活动详情失败:', res.message);
				}
			} catch (err) {
				console.error('加载活动信息出错:', err);
			}
		},
		
		// 验证手机号
		isValidPhone(phone) {
			const phoneReg = /^1[3-9]\d{9}$/;
			const isValid = phoneReg.test(phone);
			this.errors.phone = isValid ? '' : '请输入正确的手机号码';
			return isValid;
		},
		
		// 验证身份证号
		isValidIdCard(idCard) {
			// 简单验证18位身份证
			const idCardReg = /(^\d{18}$)|(^\d{17}(\d|X|x)$)/;
			const isValid = idCardReg.test(idCard);
			this.errors.idCard = isValid ? '' : '请输入正确的身份证号码';
			return isValid;
		},
		
		// 提交表单
		submitForm() {
			// 验证手机号和身份证
			const phoneValid = this.isValidPhone(this.form.phone);
			const idCardValid = this.isValidIdCard(this.form.idCard);
			
			if (!this.form.name) {
				uni.showToast({
					title: '请填写姓名',
					icon: 'none'
				});
				return;
			}
			
			if (!phoneValid) {
				uni.showToast({
					title: this.errors.phone,
					icon: 'none'
				});
				return;
			}
			
			if (!idCardValid) {
				uni.showToast({
					title: this.errors.idCard,
					icon: 'none'
				});
				return;
			}
			
			if (!this.form.date) {
				uni.showToast({
					title: '请选择参与日期',
					icon: 'none'
				});
				return;
			}
			
			if (!this.form.agreement) {
				uni.showToast({
					title: '请阅读并同意活动参与协议',
					icon: 'none'
				});
				return;
			}
			
			// 验证选择日期是否在活动时间范围内
			if (this.activityDateStart && this.activityDateEnd && this.form.date) {
				const selectedDate = new Date(this.form.date);
				const startDate = new Date(this.activityDateStart);
				const endDate = new Date(this.activityDateEnd);
				
				// 将开始日期设置为当天的开始时间
				startDate.setHours(0, 0, 0, 0);
				
				// 将结束日期设置为当天的结束时间
				endDate.setHours(23, 59, 59, 999);
				
				console.log('日期验证:', {
					selected: selectedDate,
					start: startDate,
					end: endDate
				});
				
				if (selectedDate < startDate || selectedDate > endDate) {
					uni.showToast({
						title: '所选日期不在活动时间范围内',
						icon: 'none'
					});
					return;
				}
			}
			
			uni.showLoading({
				title: '提交中...'
			});
			
			// 构建请求数据
			const formData = {
				activityId: this.activityId,
				name: this.form.name,
				phone: this.form.phone,
				idCard: this.form.idCard,
				email: this.form.email,
				count: this.form.count,
				visitDate: this.form.date,
				remark: this.form.remark
			};
			
			console.log('发送报名数据:', formData);
			
			// 使用API提交表单
			api.activities.submitRegistration(formData)
				.then(res => {
					uni.hideLoading();
					
					console.log('报名响应数据:', res);
					
					if (res.code === 200) {
						// 保存报名编号
						this.bookingCode = res.data.bookingCode;
						
						// 显示成功弹窗
						this.showSuccessPopup = true;
					} else {
						uni.showToast({
							title: res.message || '提交失败',
							icon: 'none'
						});
					}
				})
				.catch(err => {
					uni.hideLoading();
					console.error('报名提交错误:', err);
					uni.showToast({
						title: '网络错误，请稍后再试',
						icon: 'none'
					});
				});
		},
		
		// 查看订单详情
		viewOrderDetail() {
			uni.navigateTo({
				url: '/pages/user/order-detail?id=' + this.bookingCode
			});
		},
		
		// 返回首页
		returnToHome() {
			uni.switchTab({
				url: '/pages/index/index'
			});
		}
	}
}
</script>

<style lang="scss">
.register-page {
	min-height: 100vh;
	background-color: #f8f5f0;
	padding-bottom: 90px; /* 为底部按钮留出空间 */
	
	/* 导航栏 */
	.nav-bar {
		background: linear-gradient(135deg, #1E88E5, #3498DB);
		padding: 10px 20px;
		display: flex;
		align-items: center;
		height: 44px;
		position: relative;
		box-shadow: 0 4px 20px rgba(30, 136, 229, 0.15);
		
		.back-btn {
			width: 40px;
			height: 40px;
			display: flex;
			align-items: center;
			justify-content: center;
			position: absolute;
			left: 5px;
			z-index: 2;
		}
		
		.title {
			color: #fff;
			font-size: 18px;
			font-weight: bold;
			width: 100%;
			text-align: center;
			letter-spacing: 1px;
			text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
		}
	}
	
	/* 活动摘要 */
	.activity-summary {
		background-color: #fff;
		padding: 20px;
		margin: 0 12px 12px;
		box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		display: flex;
		justify-content: space-between;
		align-items: center;
		border-radius: 8px;
		
		.activity-name {
			font-size: 16px;
			font-weight: bold;
			color: #333;
			flex: 1;
		}
		
		.activity-fee {
			font-size: 16px;
			color: #FFA000;
			font-weight: bold;
		}
	}
	
	/* 表单容器 */
	.form-container {
		margin-bottom: 10px;
	}
	
	/* 表单组 */
	.form-group {
		background-color: #fff;
		padding: 15px 20px;
		margin: 0 12px 12px;
		box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		border-radius: 8px;
		
		.form-title {
			font-size: 16px;
			font-weight: bold;
			color: #333;
			margin-bottom: 15px;
			position: relative;
			padding-left: 12px;
			
			&::before {
				content: '';
				position: absolute;
				left: 0;
				top: 4px;
				width: 4px;
				height: 16px;
				background-color: #1E88E5;
				border-radius: 2px;
			}
		}
	}
	
	/* 表单项 */
	.form-item {
		margin-bottom: 15px;
		
		.form-label {
			font-size: 14px;
			color: #666;
			margin-bottom: 8px;
			display: block;
		}
		
		.form-input {
			height: 46px;
			background-color: #f9f9f9;
			border-radius: 8px;
			padding: 0 15px;
			font-size: 15px;
			color: #333;
			transition: all 0.3s ease;
			width: 100%; /* 确保宽度为100% */
			box-sizing: border-box; /* 确保padding不会增加总宽度 */
			
			&:focus {
				background-color: rgba(30, 136, 229, 0.05);
				border: 1px solid rgba(30, 136, 229, 0.3);
			}
		}
		
		.error-tip {
			font-size: 12px;
			color: #F44336;
			margin-top: 5px;
			display: block;
		}
		
		.form-textarea {
			width: 100%;
			height: 100px;
			background-color: #f9f9f9;
			border-radius: 8px;
			padding: 10px 15px;
			font-size: 15px;
			color: #333;
			transition: all 0.3s ease;
			box-sizing: border-box; /* 确保padding不会增加总宽度 */
			
			&:focus {
				background-color: rgba(30, 136, 229, 0.05);
				border: 1px solid rgba(30, 136, 229, 0.3);
			}
		}
		
		/* 数量选择器 */
		.number-stepper {
			display: flex;
			align-items: center;
			
			.step-btn {
				width: 30px;
				height: 30px;
				border-radius: 15px;
				background-color: #f2f2f2;
				display: flex;
				align-items: center;
				justify-content: center;
				font-size: 18px;
				color: #666;
				transition: all 0.3s ease;
				
				&.minus {
					color: #999;
					
					&:active {
						background-color: #e0e0e0;
						transform: scale(0.95);
					}
				}
				
				&.plus {
					background-color: rgba(30, 136, 229, 0.1);
					color: #1E88E5;
					
					&:active {
						background-color: rgba(30, 136, 229, 0.2);
						transform: scale(0.95);
					}
				}
			}
			
			.step-number {
				width: 50px;
				text-align: center;
				font-size: 16px;
				color: #333;
			}
		}
		
		/* 日期选择器 */
		&.date-picker {
			.picker-value {
				height: 46px;
				background-color: #f9f9f9;
				border-radius: 8px;
				padding: 0 15px;
				font-size: 15px;
				color: #333;
				display: flex;
				align-items: center;
				justify-content: space-between;
			}
			
			.date-hint {
				margin-top: 5px;
				text {
					font-size: 12px;
					color: #1E88E5;
				}
			}
		}
	}
	
	/* 协议部分 */
	.agreement-section {
		padding: 0 20px;
		margin-bottom: 15px;
		
		.agreement-label {
			display: flex;
			align-items: center;
			
			.agreement-text {
				font-size: 14px;
				color: #666;
			}
			
			.agreement-link {
				font-size: 14px;
				color: #1E88E5;
			}
		}
	}
	
	/* 费用明细 */
	.fee-detail {
		background-color: #fff;
		padding: 15px 20px;
		margin: 0 12px 12px;
		box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
		border-radius: 8px;
		
		.fee-title {
			font-size: 16px;
			font-weight: bold;
			color: #333;
			margin-bottom: 15px;
			position: relative;
			padding-left: 12px;
			
			&::before {
				content: '';
				position: absolute;
				left: 0;
				top: 4px;
				width: 4px;
				height: 16px;
				background-color: #1E88E5;
				border-radius: 2px;
			}
		}
		
		.fee-item {
			display: flex;
			justify-content: space-between;
			margin-bottom: 10px;
			
			.fee-label {
				font-size: 14px;
				color: #666;
			}
			
			.fee-value {
				font-size: 14px;
				color: #333;
			}
		}
		
		.fee-divider {
			height: 1px;
			background: linear-gradient(to right, rgba(30, 136, 229, 0.1), rgba(30, 136, 229, 0.5), rgba(30, 136, 229, 0.1));
			margin: 10px 0;
		}
		
		.fee-total {
			display: flex;
			justify-content: space-between;
			align-items: center;
			
			.total-label {
				font-size: 15px;
				color: #333;
				font-weight: bold;
			}
			
			.total-value {
				font-size: 18px;
				color: #FFA000;
				font-weight: bold;
			}
		}
	}
	
	/* 底部按钮栏 */
	.bottom-bar {
		position: fixed;
		bottom: 0;
		left: 0;
		right: 0;
		height: 80px;
		background-color: #fff;
		display: flex;
		align-items: center;
		padding: 0 20px;
		box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.05);
		
		.price-info {
			flex: 1;
			
			.price-label {
				font-size: 14px;
				color: #666;
			}
			
			.price-value {
				font-size: 20px;
				color: #FFA000;
				font-weight: bold;
				margin-left: 5px;
			}
		}
		
		.submit-btn {
			width: 40%;
			height: 45px;
			background: linear-gradient(to right, #1E88E5, #3498DB);
			color: #fff;
			font-size: 16px;
			font-weight: 500;
			border-radius: 22.5px;
			margin: 0;
			margin-left: auto;
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.98);
				background: linear-gradient(to right, #1976D2, #2980B9);
				box-shadow: 0 2px 8px rgba(30, 136, 229, 0.15);
			}
			
			&[disabled] {
				background: #cccccc;
				color: #ffffff;
				transform: none;
				box-shadow: none;
			}
		}
	}
	
	/* 协议弹窗 */
	.agreement-popup {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		z-index: 100;
		
		.popup-mask {
			position: absolute;
			top: 0;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: rgba(0, 0, 0, 0.5);
			backdrop-filter: blur(3px);
			-webkit-backdrop-filter: blur(3px);
		}
		
		.popup-content {
			position: absolute;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #fff;
			border-radius: 24px 24px 0 0;
			height: 70%;
			display: flex;
			flex-direction: column;
			animation: slide-up 0.3s ease;
			
			@keyframes slide-up {
				from {
					transform: translateY(100%);
				}
				to {
					transform: translateY(0);
				}
			}
		}
		
		.popup-header {
			height: 60px;
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 0 20px;
			border-bottom: 1px solid #f0f0f0;
			
			.popup-title {
				font-size: 18px;
				font-weight: bold;
				color: #333;
			}
			
			.close-btn {
				font-size: 24px;
				color: #999;
				width: 36px;
				height: 36px;
				display: flex;
				align-items: center;
				justify-content: center;
				border-radius: 18px;
				background-color: #f5f5f5;
				transition: all 0.3s ease;
				
				&:active {
					background-color: #e0e0e0;
					transform: scale(0.95);
				}
			}
		}
		
		.popup-body {
			flex: 1;
			padding: 15px 20px;
			
			.agreement-content {
				.agreement-section-title {
					font-size: 16px;
					color: #333;
					font-weight: bold;
					margin: 15px 0 10px;
					position: relative;
					padding-left: 12px;
					
					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 6px;
						width: 3px;
						height: 14px;
						background-color: #1E88E5;
						border-radius: 1.5px;
					}
				}
				
				.agreement-text {
					text {
						font-size: 14px;
						color: #666;
						display: block;
						margin-bottom: 8px;
						line-height: 1.5;
					}
				}
			}
		}
		
		.popup-footer {
			height: 80px;
			padding: 15px 20px;
			border-top: 1px solid #f0f0f0;
			
			.agree-btn {
				height: 48px;
				background: linear-gradient(to right, #1E88E5, #3498DB);
				color: #fff;
				font-size: 16px;
				font-weight: 500;
				border-radius: 24px;
				margin: 0;
				transition: all 0.3s ease;
				
				&:active {
					transform: scale(0.98);
					background: linear-gradient(to right, #1976D2, #2980B9);
					box-shadow: 0 2px 8px rgba(30, 136, 229, 0.15);
				}
			}
		}
	}
	
	/* 成功弹窗 */
	.success-popup {
		position: fixed;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: rgba(0, 0, 0, 0.5);
		z-index: 100;
		display: flex;
		justify-content: center;
		align-items: center;
		backdrop-filter: blur(3px);
		-webkit-backdrop-filter: blur(3px);
		animation: fade-in 0.3s ease;
		
		@keyframes fade-in {
			from {
				opacity: 0;
			}
			to {
				opacity: 1;
			}
		}
		
		.success-content {
			width: 80%;
			background-color: #fff;
			border-radius: 20px;
			padding: 30px 20px;
			display: flex;
			flex-direction: column;
			align-items: center;
			box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
			animation: scale-in 0.3s ease;
			
			@keyframes scale-in {
				from {
					transform: scale(0.9);
					opacity: 0;
				}
				to {
					transform: scale(1);
					opacity: 1;
				}
			}
			
			.success-icon {
				width: 80px;
				height: 80px;
				margin-bottom: 20px;
			}
			
			.success-title {
				font-size: 22px;
				color: #1E88E5;
				font-weight: bold;
				margin-bottom: 10px;
			}
			
			.success-message {
				font-size: 15px;
				color: #666;
				margin-bottom: 20px;
				text-align: center;
			}
			
			.success-code {
				background-color: rgba(30, 136, 229, 0.05);
				padding: 15px 20px;
				border-radius: 10px;
				margin-bottom: 30px;
				width: 100%;
				text-align: center;
				border-left: 3px solid #1E88E5;
				box-shadow: 0 2px 8px rgba(30, 136, 229, 0.1);
				position: relative;
				overflow: hidden;
				
				&::before {
					content: '';
					position: absolute;
					top: 0;
					right: 0;
					width: 60px;
					height: 60px;
					background: radial-gradient(circle, rgba(30, 136, 229, 0.1) 0%, rgba(255, 255, 255, 0) 70%);
					border-radius: 50%;
				}
				
				text {
					font-size: 15px;
					font-weight: 500;
					color: #1E88E5;
					display: block;
					position: relative;
					z-index: 1;
				}
			}
			
			.success-btns {
				display: flex;
				width: 100%;
				
				.view-btn, .return-btn {
					flex: 1;
					height: 45px;
					border-radius: 22.5px;
					font-size: 16px;
					margin: 0 10px;
					transition: all 0.3s ease;
				}
				
				.view-btn {
					background-color: rgba(30, 136, 229, 0.1);
					color: #1E88E5;
					border: 1px solid #1E88E5;
					
					&:active {
						background-color: rgba(30, 136, 229, 0.2);
						transform: scale(0.98);
					}
				}
				
				.return-btn {
					background: linear-gradient(to right, #1E88E5, #3498DB);
					color: #fff;
					
					&:active {
						transform: scale(0.98);
						background: linear-gradient(to right, #1976D2, #2980B9);
					}
				}
			}
		}
	}
}
</style> 