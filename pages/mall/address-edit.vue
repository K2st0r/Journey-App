<template>
	<view class="address-edit-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">{{ mode === 'add' ? '添加地址' : '编辑地址' }}</text>
			<view class="save-btn" @tap="saveAddress">
				<text class="save-text">保存</text>
			</view>
		</view>

		<!-- 表单内容 -->
		<view class="form-container">
			<view class="form-item">
				<text class="label">收货人</text>
				<input 
					class="input" 
					v-model="formData.name" 
					placeholder="请输入收货人姓名"
					placeholder-style="color: #9E9E9E;"
					maxlength="20"
				/>
			</view>

			<view class="form-item">
				<text class="label">手机号码</text>
				<input 
					class="input" 
					v-model="formData.phone" 
					placeholder="请输入手机号码"
					placeholder-style="color: #9E9E9E;"
					type="number"
					maxlength="11"
				/>
			</view>

			<view class="form-item region-item" @tap="selectRegion">
				<text class="label">所在地区</text>
				<view class="region-content">
					<text class="region-text" v-if="regionText">{{ regionText }}</text>
					<text class="region-placeholder" v-else>请选择省市区</text>
					<uni-icons type="right" size="16" color="#2196F3"></uni-icons>
				</view>
			</view>

			<view class="form-item textarea-item">
				<text class="label">详细地址</text>
				<textarea 
					class="textarea" 
					v-model="formData.detail" 
					placeholder="请输入详细地址（如街道、门牌号等）"
					placeholder-style="color: #9E9E9E;"
					maxlength="200"
					auto-height
				/>
			</view>

			<view class="form-item switch-item">
				<text class="label">设为默认</text>
				<switch 
					class="switch" 
					:checked="formData.isDefault" 
					@change="onDefaultChange"
					color="#2196F3"
				/>
			</view>
		</view>

		<!-- 删除按钮（编辑模式下显示） -->
		<view class="delete-container" v-if="mode === 'edit'">
			<button class="delete-btn" @tap="deleteAddress">删除地址</button>
		</view>
		
		<!-- 引入地区选择器组件 -->
		<region-picker 
			:visible="showRegionPicker" 
			:defaultRegion="regionText" 
			@cancel="cancelRegionSelect" 
			@confirm="confirmRegionSelect"
		></region-picker>
	</view>
</template>

<script>
	import api from '@/api/index.js'
	import RegionPicker from '@/components/region-picker/region-picker.vue'

	export default {
		components: {
			RegionPicker
		},
		data() {
			return {
				statusBarHeight: 0,
				mode: 'add', // add: 添加, edit: 编辑
				addressId: null,
				formData: {
					name: '',
					phone: '',
					province: '',
					city: '',
					district: '',
					detail: '',
					isDefault: false
				},
				isLoading: false,
				showRegionPicker: false
			}
		},
		computed: {
			regionText() {
				const { province, city, district } = this.formData;
				if (province && city && district) {
					return `${province} ${city} ${district}`;
				}
				return '';
			}
		},
		onLoad(options) {
			console.log('===== 地址编辑页面初始化 =====');
			console.log('页面参数:', options);
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 获取操作模式
			this.mode = options.mode || 'add';
			
			// 如果是编辑模式，获取地址ID并加载地址详情
			if (this.mode === 'edit' && options.id) {
				this.addressId = options.id;
				this.loadAddressDetail();
			}
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 加载地址详情
			async loadAddressDetail() {
				console.log('加载地址详情:', this.addressId);
				
				try {
					uni.showLoading({
						title: '加载中...'
					});
					
					const response = await api.address.getAddressDetail(this.addressId);
					console.log('地址详情API响应:', response);
					
					uni.hideLoading();
					
					if (response.code === 200 && response.data) {
						const data = response.data;
						this.formData = {
							name: data.name || '',
							phone: data.phone || '',
							province: data.province || '',
							city: data.city || '',
							district: data.district || '',
							detail: data.detail || '',
							isDefault: data.isDefault || false
						};
						console.log('地址详情加载成功:', this.formData);
					} else {
						uni.showToast({
							title: response.message || '地址不存在',
							icon: 'none'
						});
						setTimeout(() => {
							uni.navigateBack();
						}, 1500);
					}
				} catch (error) {
					console.error('获取地址详情失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '获取地址详情失败',
						icon: 'none'
					});
				}
			},
			
			// 选择地区
			selectRegion() {
				console.log('选择地区');
				this.showRegionPicker = true;
			},
			
			// 取消地区选择
			cancelRegionSelect() {
				this.showRegionPicker = false;
			},
			
			// 确认地区选择
			confirmRegionSelect(regionData) {
				console.log('已选择地区:', regionData);
				this.showRegionPicker = false;
				
				if (regionData && regionData.region) {
					// 假设regionData.region的格式为"省份 城市 区/县"
					const regionParts = regionData.region.split(' ');
					if (regionParts.length >= 3) {
						this.formData.province = regionParts[0];
						this.formData.city = regionParts[1];
						this.formData.district = regionParts[2];
					}
				}
			},
			
			// 默认地址开关变化
			onDefaultChange(e) {
				this.formData.isDefault = e.detail.value;
				console.log('默认地址状态:', this.formData.isDefault);
			},
			
			// 表单验证
			validateForm() {
				const { name, phone, province, city, district, detail } = this.formData;
				
				if (!name.trim()) {
					uni.showToast({
						title: '请输入收货人姓名',
						icon: 'none'
					});
					return false;
				}
				
				if (!phone.trim()) {
					uni.showToast({
						title: '请输入手机号码',
						icon: 'none'
					});
					return false;
				}
				
				// 简单的手机号验证
				const phoneRegex = /^1[3-9]\d{9}$/;
				if (!phoneRegex.test(phone)) {
					uni.showToast({
						title: '手机号码格式不正确',
						icon: 'none'
					});
					return false;
				}
				
				if (!province || !city || !district) {
					uni.showToast({
						title: '请选择所在地区',
						icon: 'none'
					});
					return false;
				}
				
				if (!detail.trim()) {
					uni.showToast({
						title: '请输入详细地址',
						icon: 'none'
					});
					return false;
				}
				
				return true;
			},
			
			// 保存地址
			async saveAddress() {
				console.log('保存地址:', this.formData);
				
				if (!this.validateForm()) {
					return;
				}
				
				if (this.isLoading) {
					return;
				}
				
				this.isLoading = true;
				
				try {
					uni.showLoading({
						title: this.mode === 'add' ? '添加中...' : '保存中...'
					});
					
					let response;
					if (this.mode === 'add') {
						// 添加地址
						response = await api.address.addAddress(this.formData);
					} else {
						// 更新地址
						response = await api.address.updateAddress(this.addressId, this.formData);
					}
					
					console.log('保存地址API响应:', response);
					
					uni.hideLoading();
					
					if (response.code === 200) {
						uni.showToast({
							title: this.mode === 'add' ? '添加成功' : '保存成功',
							icon: 'success'
						});
						
						setTimeout(() => {
							uni.navigateBack();
						}, 1500);
					} else if (response.code === 401 && response.retryable) {
						// 401错误特殊处理
						console.warn('保存地址时遇到认证错误，尝试重新获取token');
						
						// 显示错误提示
						uni.showToast({
							title: '保存失败，请重试',
							icon: 'none'
						});
						
						// 延迟后重试
						setTimeout(() => {
							this.saveAddress();
						}, 1000);
					} else {
						uni.showToast({
							title: response.message || '操作失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('保存地址失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '网络错误，请稍后重试',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
				}
			},
			
			// 删除地址
			deleteAddress() {
				console.log('删除地址:', this.addressId);
				
				uni.showModal({
					title: '确认删除',
					content: '确定要删除这个地址吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({
									title: '删除中...'
								});
								
								const response = await api.address.deleteAddress(this.addressId);
								console.log('删除地址API响应:', response);
								
								uni.hideLoading();
								
								if (response.code === 200) {
									uni.showToast({
										title: '删除成功',
										icon: 'success'
									});
									
									setTimeout(() => {
										uni.navigateBack();
									}, 1500);
								} else {
									uni.showToast({
										title: response.message || '删除失败',
										icon: 'none'
									});
								}
							} catch (error) {
								console.error('删除地址失败:', error);
								uni.hideLoading();
								uni.showToast({
									title: '删除失败，请稍后重试',
									icon: 'none'
								});
							}
						}
					}
				});
			}
		}
	}
</script>

<style lang="scss">
	.address-edit-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		padding-top: calc(var(--status-bar-height) + 88rpx);
		padding-bottom: env(safe-area-inset-bottom);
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

		.save-btn {
			padding: 10rpx 20rpx;
			background: rgba(255, 255, 255, 0.2);
			border-radius: 30rpx;
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.92);
				background: rgba(255, 255, 255, 0.3);
			}

			.save-text {
				font-size: 28rpx;
				color: #fff;
				font-weight: bold;
			}
		}
	}

	.form-container {
		background: #fff;
		margin: 20rpx;
		border-radius: 12rpx;
		overflow: hidden;
		box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);

		.form-item {
			display: flex;
			align-items: center;
			padding: 30rpx;
			border-bottom: 1rpx solid #f0f0f0;
			position: relative;

			&:last-child {
				border-bottom: none;
			}
			
			&:active {
				background-color: rgba(33, 150, 243, 0.03);
			}

			.label {
				width: 140rpx;
				font-size: 28rpx;
				color: #212121;
				font-weight: 500;
				flex-shrink: 0;
			}

			.input {
				flex: 1;
				font-size: 28rpx;
				color: #212121;
				height: 60rpx;
				padding: 0 10rpx;
			}

			.textarea {
				flex: 1;
				font-size: 28rpx;
				color: #212121;
				min-height: 120rpx;
				padding: 10rpx;
				line-height: 1.5;
			}
			
			&.textarea-item {
				align-items: flex-start;
				
				.label {
					margin-top: 10rpx;
				}
			}

			&.region-item {
				.region-content {
					flex: 1;
					display: flex;
					align-items: center;
					justify-content: space-between;

					.region-text {
						font-size: 28rpx;
						color: #212121;
					}

					.region-placeholder {
						font-size: 28rpx;
						color: #9E9E9E;
					}
				}
			}

			&.switch-item {
				.switch {
					transform: scale(0.8);
				}
			}
		}
	}

	.delete-container {
		margin: 40rpx 20rpx 20rpx;

		.delete-btn {
			width: 100%;
			height: 90rpx;
			line-height: 90rpx;
			text-align: center;
			background: #fff;
			color: #FF5252;
			font-size: 30rpx;
			font-weight: 500;
			border: 1rpx solid rgba(255, 82, 82, 0.3);
			border-radius: 45rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.98);
				background-color: rgba(255, 82, 82, 0.05);
			}
		}
	}
</style> 