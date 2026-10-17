<template>
	<view class="address-list-container">
		<!-- 顶部导航栏 -->
		<view class="header" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="back-btn" @tap="goBack">
				<uni-icons type="left" size="20" color="#fff"></uni-icons>
			</view>
			<text class="title">{{ selectMode ? '选择地址' : '地址管理' }}</text>
			<view class="right-btn" v-if="!selectMode" @tap="addAddress">
				<uni-icons type="plus" size="20" color="#fff"></uni-icons>
			</view>
		</view>

		<!-- 加载状态 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>

		<!-- 空状态 -->
		<view class="empty-container" v-else-if="addressList.length === 0">
			<view class="empty-image">
				<image src="/static/empty-address.png" mode="aspectFit"></image>
			</view>
			<text class="empty-text">暂无收货地址</text>
			<button class="add-first-btn" @tap="addAddress">添加地址</button>
			<view class="ocean-decoration"></view>
		</view>

		<!-- 地址列表 -->
		<view class="address-list" v-else>
			<view 
				class="address-item" 
				v-for="(item, index) in addressList" 
				:key="item.id" 
				@tap="handleAddressClick(item)"
				:class="{ 'selected': selectMode && item.id === selectedId }"
			>
				<view class="address-icon">
					<uni-icons type="location" size="22" color="#2196F3"></uni-icons>
				</view>
				<view class="info">
					<view class="user-info">
						<text class="name">{{ item.name }}</text>
						<text class="phone">{{ item.phone }}</text>
						<view class="default-tag" v-if="item.isDefault">
							<uni-icons type="star-filled" size="12" color="#fff"></uni-icons>
							<text>默认</text>
						</view>
					</view>
					<view class="address-text">
						{{ item.province }}{{ item.city }}{{ item.district }}{{ item.detail }}
					</view>
				</view>
				
				<!-- 选择模式下的选中图标 -->
				<view class="selected-icon" v-if="selectMode && item.id === selectedId">
					<uni-icons type="checkmarkempty" size="24" color="#2196F3"></uni-icons>
				</view>
				
				<!-- 管理模式下的操作按钮 -->
				<view class="actions" v-if="!selectMode" @tap.stop="">
					<!-- 设为默认按钮 -->
					<view class="default-btn-container" v-if="!item.isDefault">
						<view class="action-btn" @tap="setDefaultAddress(item)">
							<uni-icons type="star" size="14" color="#666"></uni-icons>
							<text class="action-text">设默认</text>
						</view>
					</view>
					
					<!-- 编辑和删除按钮 -->
					<view class="bottom-btns">
						<view class="action-btn edit-btn" @tap="editAddress(item)">
							<uni-icons type="compose" size="14" color="#fff"></uni-icons>
							<text class="action-text">编辑</text>
						</view>
						<view class="action-btn delete-btn" @tap="deleteAddress(item)">
							<uni-icons type="trash" size="14" color="#fff"></uni-icons>
							<text class="action-text">删除</text>
						</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 底部按钮 -->
		<view class="bottom-bar" v-if="addressList.length > 0">
			<button class="add-btn" @tap="addAddress">{{ selectMode ? '添加新地址' : '新增收货地址' }}</button>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				statusBarHeight: 0,
				selectedId: '',
				selectMode: false, // 是否为选择模式
				isLoading: true,
				addressList: []  // 确保初始化为空数组，不包含任何默认数据
			}
		},
		onLoad(options) {
			console.log('===== 地址列表页面初始化 =====');
			console.log('页面参数:', options);
			
			// 获取状态栏高度
			const systemInfo = uni.getSystemInfoSync();
			this.statusBarHeight = systemInfo.statusBarHeight;
			
			// 判断是否为选择模式
			this.selectMode = options.selectMode === 'true';
			
			// 获取当前选中的地址ID
			if (options.selectedId) {
				this.selectedId = options.selectedId;
			}
			
			// 加载地址列表
			this.loadAddressList();
		},
		onShow() {
			// 页面显示时刷新地址列表（从地址编辑页返回时）
			if (!this.isLoading) {
				this.loadAddressList();
			}
		},
		methods: {
			// 返回上一页
			goBack() {
				uni.navigateBack();
			},
			
			// 加载地址列表
			async loadAddressList() {
				console.log('开始加载地址列表...');
				this.isLoading = true;
				this.addressList = []; // 先清空现有列表，防止显示旧数据
				
				try {
					const response = await api.address.getAddressList();
					console.log('地址列表API响应:', response);
					
					if (response && response.code === 200) {
						// 确保response.data是数组
						if (Array.isArray(response.data)) {
							this.addressList = response.data;
						} else if (response.data === null) {
							// 如果数据为null，设为空数组
							this.addressList = [];
							console.log('服务器返回空数据，设置为空数组');
						} else if (typeof response.data === 'object' && response.data !== null) {
							// 如果数据是对象但不是数组，尝试转换
							try {
								const tempArray = Object.values(response.data);
								this.addressList = tempArray;
								console.warn('地址列表数据格式转换:', tempArray);
							} catch (err) {
								this.addressList = [];
								console.warn('地址数据格式转换失败，使用空数组');
							}
						} else {
							// 其他格式，使用空数组
							this.addressList = [];
							console.warn('地址数据格式无法识别，使用空数组');
						}
						console.log('地址列表加载成功:', this.addressList);
						
						// 如果在选择模式下且有默认地址，自动选中默认地址
						if (this.selectMode && !this.selectedId && this.addressList.length > 0) {
							try {
								const defaultAddress = this.addressList.find(addr => addr && typeof addr === 'object' && addr.isDefault);
								if (defaultAddress && defaultAddress.id) {
									this.selectedId = defaultAddress.id;
									console.log('自动选择默认地址:', defaultAddress.id);
								} else if (this.addressList[0] && this.addressList[0].id) {
									// 如果没有默认地址，选择第一个
									this.selectedId = this.addressList[0].id;
									console.log('未找到默认地址，选择第一个地址:', this.addressList[0].id);
								}
							} catch (err) {
								console.error('选择地址时出错:', err);
							}
						}
					} else {
						console.warn('地址列表响应异常:', response);
						this.handleLoadError(response?.message || '获取地址列表失败');
					}
				} catch (error) {
					console.error('获取地址列表失败:', error);
					this.handleLoadError('网络请求失败，请稍后重试');
				} finally {
					this.isLoading = false;
				}
			},
			
			// 处理加载错误
			handleLoadError(message) {
				console.error('地址列表API调用失败:', message);
				this.addressList = [];
				
				uni.showToast({
					title: message,
					icon: 'none',
					duration: 2000
				});
			},
			
			// 处理地址点击
			handleAddressClick(address) {
				if (this.selectMode) {
					// 选择模式：选中地址并返回
					this.selectAddress(address);
				} else {
					// 管理模式：进入地址详情/编辑页面
					this.editAddress(address);
				}
			},
			
			// 选择地址
			selectAddress(address) {
				console.log('选择地址:', address);
				
				// 通过事件通道将选中的地址传回上一页
				try {
					const eventChannel = this.getOpenerEventChannel();
					if (eventChannel) {
						eventChannel.emit('selectedAddress', address);
					}
				} catch (error) {
					console.warn('事件通道不可用，使用全局事件');
					// 备用方案：使用全局事件
					uni.$emit('selectedAddress', address);
				}
				
				uni.navigateBack();
			},
			
			// 设置默认地址
			async setDefaultAddress(address) {
				console.log('设置默认地址:', address);
				
				try {
					uni.showLoading({
						title: '设置中...'
					});
					
					const response = await api.address.setDefaultAddress(address.id);
					console.log('设置默认地址API响应:', response);
					
					uni.hideLoading();
					
					if (response.code === 200) {
						uni.showToast({
							title: '设置成功',
							icon: 'success'
						});
						
						// 刷新地址列表
						this.loadAddressList();
					} else {
						uni.showToast({
							title: response.message || '设置失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('设置默认地址失败:', error);
					uni.hideLoading();
					uni.showToast({
						title: '设置失败，请稍后重试',
						icon: 'none'
					});
				}
			},
			
			// 编辑地址
			editAddress(address) {
				console.log('编辑地址:', address);
				
				uni.navigateTo({
					url: `/pages/mall/address-edit?id=${address.id}&mode=edit`
				});
			},
			
			// 删除地址
			deleteAddress(address) {
				console.log('删除地址:', address);
				
				uni.showModal({
					title: '确认删除',
					content: '确定要删除这个地址吗？',
					success: async (res) => {
						if (res.confirm) {
							try {
								uni.showLoading({
									title: '删除中...'
								});
								
								const response = await api.address.deleteAddress(address.id);
								console.log('删除地址API响应:', response);
								
								uni.hideLoading();
								
								if (response.code === 200) {
									uni.showToast({
										title: '删除成功',
										icon: 'success'
									});
									
									// 刷新地址列表
									this.loadAddressList();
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
			},
			
			// 添加新地址
			addAddress() {
				console.log('添加新地址');
				
				uni.navigateTo({
					url: '/pages/mall/address-edit?mode=add'
				});
			}
		}
	}
</script>

<style lang="scss">
	.address-list-container {
		min-height: 100vh;
		background-color: #f5f6fa;
		padding-top: calc(var(--status-bar-height) + 88rpx);
		padding-bottom: calc(120rpx + env(safe-area-inset-bottom));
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

		.right-btn {
			width: 60rpx;
			height: 60rpx;
			display: flex;
			align-items: center;
			justify-content: center;
			background: rgba(255, 255, 255, 0.2);
			border-radius: 50%;
			transition: all 0.3s ease;
			
			&:active {
				transform: scale(0.92);
				background: rgba(255, 255, 255, 0.3);
			}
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

	.empty-container {
		display: flex;
		flex-direction: column;
		align-items: center;
		justify-content: center;
		height: 60vh;
		position: relative;

		.empty-image {
			width: 240rpx;
			height: 240rpx;
			margin-bottom: 30rpx;
			
			image {
				width: 100%;
				height: 100%;
			}
		}

		.empty-text {
			font-size: 28rpx;
			color: #9E9E9E;
			margin-bottom: 60rpx;
		}

		.add-first-btn {
			width: 240rpx;
			height: 80rpx;
			line-height: 80rpx;
			text-align: center;
			width: 200rpx;
			height: 72rpx;
			line-height: 72rpx;
			text-align: center;
			background: #ff6b6b;
			color: #fff;
			font-size: 28rpx;
			border-radius: 36rpx;
			border: none;
		}
	}

	.address-list {
		padding: 20rpx;

		.address-item {
			background: #fff;
			border-radius: 12rpx;
			padding: 30rpx;
			margin-bottom: 20rpx;
			display: flex;
			position: relative;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.05);
			overflow: visible; /* 确保按钮可以显示 */
			padding-bottom: 80rpx; /* 为底部按钮留出空间 */
			
			&.selected {
				border: 2rpx solid #2196F3;
				background: rgba(33, 150, 243, 0.05);
			}

			.address-icon {
				width: 60rpx;
				height: 60rpx;
				display: flex;
				align-items: center;
				justify-content: center;
			}

			.info {
				flex: 1;
				margin-right: 110rpx; /* 为右侧按钮留出空间 */

				.user-info {
					margin-bottom: 10rpx;
					display: flex;
					align-items: center;
					flex-wrap: wrap;

					.name {
						font-size: 32rpx;
						font-weight: 500;
						color: #333;
						margin-right: 20rpx;
					}

					.phone {
						font-size: 28rpx;
						color: #666;
						margin-right: 20rpx;
					}

					.default-tag {
						background: linear-gradient(135deg, #FF9800, #F57C00);
						color: #fff;
						font-size: 20rpx;
						padding: 4rpx 12rpx;
						border-radius: 20rpx;
						line-height: 1;
						box-shadow: 0 2rpx 4rpx rgba(255, 152, 0, 0.3);
						display: flex;
						align-items: center;
						
						uni-icons {
							margin-right: 4rpx;
						}
						
						text {
							font-size: 20rpx;
							font-weight: 500;
						}
					}
				}

				.address-text {
					font-size: 28rpx;
					color: #666;
					line-height: 1.4;
				}
			}

			.selected-icon {
				position: absolute;
				right: 30rpx;
				top: 30rpx;
				width: 40rpx;
				height: 40rpx;
				display: flex;
				align-items: center;
				justify-content: center;
			}

			.actions {
				/* 调整操作按钮布局 */
				
				.default-btn-container {
					position: absolute;
					right: 20rpx;
					top: 55rpx;
					display: flex;
					justify-content: flex-end;
				}
				
				.bottom-btns {
					position: absolute;
					right: 20rpx;
					bottom: 20rpx;
					display: flex;
					gap: 10rpx;
					justify-content: flex-end;
				}
				
				.action-btn {
					padding: 6rpx 14rpx;
					border-radius: 20rpx;
					min-width: 90rpx;
					text-align: center;
					background: #f5f5f5;
					box-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.05);
					transition: all 0.2s ease;
					display: flex;
					align-items: center;
					justify-content: center;
					
					&:active {
						transform: scale(0.95);
					}
					
					&.edit-btn {
						background: linear-gradient(135deg, #2196F3, #1976D2);
						box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
						border: none;
						
						.action-text {
							color: #fff;
						}
					}
					
					&.delete-btn {
						background: linear-gradient(135deg, #ff4757, #ff6b81);
						box-shadow: 0 2rpx 6rpx rgba(255, 71, 87, 0.3);
						border: none;
						
						.action-text {
							color: #fff;
						}
					}

					.action-text {
						font-size: 22rpx;
						color: #666;
						font-weight: 500;
						margin-left: 4rpx;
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
		padding: 20rpx 30rpx;
		padding-bottom: calc(20rpx + env(safe-area-inset-bottom));
		background: #fff;
		box-shadow: 0 -4rpx 10rpx rgba(0, 0, 0, 0.05);
		z-index: 90;

		.add-btn {
			height: 90rpx;
			line-height: 90rpx;
			text-align: center;
			background: linear-gradient(135deg, #2196F3, #0D47A1);
			color: #fff;
			font-size: 30rpx;
			font-weight: bold;
			border-radius: 45rpx;
			border: none;
			box-shadow: 0 6rpx 16rpx rgba(33, 150, 243, 0.4);
			letter-spacing: 2rpx;
			position: relative;
			overflow: hidden;
			transition: all 0.3s ease;
			
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: -100%;
				width: 100%;
				height: 100%;
				background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
				animation: shimmer 2s infinite;
			}
			
			&:active {
				transform: scale(0.98);
				box-shadow: 0 2rpx 8rpx rgba(33, 150, 243, 0.3);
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
	
	@keyframes shimmer {
		0% { left: -100%; }
		100% { left: 100%; }
	}
</style> 