<template>
	<view class="create-post">
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="left" @tap="goBack">
				<uni-icons type="left" size="20" color="#333"></uni-icons>
			</view>
			<view class="title">发布帖子</view>
			<view class="right"></view>
		</view>

		<!-- 帖子内容 -->
		<view class="post-content" :style="{ paddingTop: statusBarHeight + 88 + 'px' }">
			<!-- 分类选择 -->
			<view class="category-selector">
				<view class="category-title">选择分类<text class="required">*</text></view>
				<scroll-view scroll-x="true" class="category-scroll">
					<view 
						v-for="(category, index) in categories" 
						:key="index"
						:class="['category-item', selectedCategory.id === category.id ? 'active' : '']"
						@tap="selectCategory(category, index)"
					>
						{{ category.name }}
					</view>
				</scroll-view>
			</view>

			<!-- 标题输入 -->
			<view class="input-group">
				<input 
					type="text" 
					v-model="postData.title" 
					placeholder="请输入标题（必填）" 
					maxlength="50" 
					:focus="true"
				/>
				<text :class="['word-count', postData.title.length > 0 ? 'has-content' : '']">{{ postData.title.length }}/50</text>
			</view>

			<!-- 内容输入 -->
			<view class="input-group content">
				<textarea 
					v-model="postData.content" 
					placeholder="分享你的想法和经历...（必填）" 
					maxlength="1000" 
					auto-height
				/>
				<text :class="['word-count', postData.content.length > 0 ? 'has-content' : '']">{{ postData.content.length }}/1000</text>
			</view>

			<!-- 图片上传 -->
			<view class="upload-section">
				<view class="upload-header">
					<view class="upload-title">添加图片</view>
					<view class="upload-subtitle">最多可添加9张图片</view>
				</view>
				<view class="image-list">
					<view class="image-item" v-for="(img, index) in postData.images" :key="index">
						<image :src="img" mode="aspectFill"></image>
						<view class="delete-btn" @tap.stop="deleteImage(index)">
							<uni-icons type="trash" size="16" color="#fff"></uni-icons>
						</view>
						<view class="image-mask" @tap.stop="previewImage(index)"></view>
					</view>
					<view class="upload-btn" @tap="chooseImage" v-if="postData.images.length < 9">
						<uni-icons type="camera-filled" size="28" color="#1E88E5"></uni-icons>
						<text>上传图片</text>
					</view>
				</view>
			</view>
			
			<!-- 提交按钮 -->
			<view class="submit-section">
				<button 
					:class="['submit-button', canSubmit ? 'active' : '']" 
					:disabled="!canSubmit"
					@tap="submitPost"
				>
					发布帖子
				</button>
			</view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js';

	export default {
		data() {
			return {
				postData: {
					title: '',
					content: '',
					categoryId: null,
					images: []
				},
				categories: [],
				categoryIndex: 0,
				selectedCategory: {},
				userInfo: null,
				statusBarHeight: 20
			};
		},
		computed: {
			canSubmit() {
				return this.postData.title.trim() && 
					   this.postData.content.trim() && 
					   this.postData.categoryId !== null;
			}
		},
		onLoad() {
			// 获取用户信息
			this.getUserInfo();
			// 获取分类列表
			this.loadCategories();
			// 获取状态栏高度
			this.getStatusBarHeight();
		},
		methods: {
			// 获取状态栏高度
			getStatusBarHeight() {
				// 获取系统信息
				const systemInfo = uni.getSystemInfoSync();
				// 设置状态栏高度（单位px）
				this.statusBarHeight = systemInfo.statusBarHeight || 20;
			},
			// 获取用户信息
			async getUserInfo() {
				try {
					const userInfoStr = uni.getStorageSync('userInfo');
					if (userInfoStr) {
						this.userInfo = JSON.parse(userInfoStr);
					} else {
						// 未登录时提示并返回
						uni.showToast({
							title: '请先登录',
							icon: 'none'
						});
						setTimeout(() => {
							uni.navigateBack();
						}, 1500);
					}
				} catch (e) {
					console.error('获取用户信息失败:', e);
					uni.showToast({
						title: '获取用户信息失败',
						icon: 'none'
					});
				}
			},
			// 获取分类列表
			async loadCategories() {
				try {
					const res = await api.forum.getForumCategories();
					if (res && res.code === 200 && res.data) {
						// 过滤掉"全部"分类
						this.categories = res.data.filter(item => item.id !== 0 && item.name !== '全部');
						if (this.categories.length > 0) {
							this.selectedCategory = this.categories[0];
							this.postData.categoryId = this.categories[0].id;
						}
					}
				} catch (error) {
					console.error('获取分类列表失败:', error);
					uni.showToast({
						title: '获取分类失败',
						icon: 'none'
					});
				}
			},
			// 直接点击选择分类
			selectCategory(category, index) {
				this.categoryIndex = index;
				this.selectedCategory = category;
				this.postData.categoryId = category.id;
			},
			// 分类选择改变（兼容旧方法）
			onCategoryChange(e) {
				this.categoryIndex = e.detail.value;
				this.selectedCategory = this.categories[this.categoryIndex];
				this.postData.categoryId = this.selectedCategory.id;
			},
			// 预览图片
			previewImage(index) {
				uni.previewImage({
					urls: this.postData.images,
					current: index
				});
			},
			// 选择图片
			chooseImage() {
				uni.chooseImage({
					count: 9 - this.postData.images.length,
					sizeType: ['compressed'], // 压缩图片
					success: (res) => {
						const tempFilePaths = res.tempFilePaths;
						const uploadTasks = tempFilePaths.map(filePath => {
							return api.forum.uploadImage(filePath)
								.then(result => {
									// 成功后返回图片URL
									return result.url;
								});
						});
						
						// 处理所有上传任务
						Promise.all(uploadTasks)
							.then(uploadedUrls => {
								this.postData.images = [...this.postData.images, ...uploadedUrls];
								uni.showToast({
									title: '上传成功',
									icon: 'success'
								});
							})
							.catch(err => {
								console.error('上传图片失败:', err);
								uni.showToast({
									title: '上传图片失败',
									icon: 'none'
								});
							});
					}
				});
			},
			// 删除图片
			deleteImage(index) {
				uni.showModal({
					title: '提示',
					content: '确定要删除这张图片吗？',
					success: (res) => {
						if (res.confirm) {
				this.postData.images.splice(index, 1);
						}
					}
				});
			},
			// 提交帖子
			async submitPost() {
				if (!this.canSubmit) {
					uni.showToast({
						title: '请填写完整信息',
						icon: 'none'
					});
					return;
				}

				if (!this.userInfo) {
					uni.showToast({
						title: '请先登录',
						icon: 'none'
					});
					return;
				}

				try {
					// 图片已在选择时上传到服务器，这里直接使用
					const postDataWithUser = {
						...this.postData,
						userId: this.userInfo.id,
						userName: this.userInfo.nickname || this.userInfo.username,
						userAvatar: this.userInfo.avatar || '/static/logo.png'
					};

					const res = await api.forum.createForumPost(postDataWithUser);
					
					// 优化判断逻辑，更明确的成功条件
					if (res && (res.code === 200 || res.code === 201)) {
						uni.showToast({
							title: '发布成功',
							icon: 'success'
						});
						// 返回上一页并刷新
						setTimeout(() => {
							const pages = getCurrentPages();
							const prevPage = pages[pages.length - 2];
							if (prevPage && prevPage.$vm && prevPage.$vm.loadPosts) {
								prevPage.$vm.loadPosts();
							}
							uni.navigateBack();
						}, 1500);
					} else {
						uni.showToast({
							title: res?.message || res?.msg || '发布失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('发布帖子失败:', error);
					uni.showToast({
						title: '发布失败',
						icon: 'none'
					});
				}
			},
			// 返回上一页
			goBack() {
				if (this.postData.title || this.postData.content || this.postData.images.length > 0) {
					uni.showModal({
						title: '提示',
						content: '内容尚未发布，确定要离开吗？',
						success: (res) => {
							if (res.confirm) {
								uni.navigateBack();
							}
						}
					});
				} else {
				uni.navigateBack();
				}
			}
		}
	}
</script>

<style lang="scss">
	.create-post {
		min-height: 100vh;
		background-color: #f8faff;
		background: linear-gradient(135deg, #f0f5ff 0%, #e6f7ff 100%);

		.nav-bar {
			position: fixed;
			top: 0;
			left: 0;
			right: 0;
			height: 88rpx;
			background-color: rgba(255, 255, 255, 0.95);
			backdrop-filter: blur(10px);
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 0 30rpx;
			z-index: 100;
			box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.05);
			border-bottom: 1rpx solid rgba(30, 136, 229, 0.1);

			.left {
				padding: 20rpx;
				transition: opacity 0.3s ease;
				
				&:active {
					opacity: 0.7;
				}
			}

			.title {
				font-size: 32rpx;
				font-weight: 600;
				color: #333;
				letter-spacing: 1rpx;
			}

			.right {
				padding: 20rpx;
			}
		}

		.post-content {
			padding: 20rpx 30rpx 50rpx;
			
			// 分类选择器
			.category-selector {
				margin-bottom: 20rpx;
				
				.category-title {
					font-size: 28rpx;
					color: #333;
					font-weight: 600;
					margin-bottom: 12rpx;
					padding-left: 10rpx;
					
					.required {
						color: #f56c6c;
						margin-left: 4rpx;
					}
				}
				
				.category-scroll {
					white-space: nowrap;
					padding: 10rpx 0;
					
					&::-webkit-scrollbar {
						display: none;
					}
					
					.category-item {
						display: inline-block;
						padding: 12rpx 30rpx;
						margin-right: 20rpx;
						background-color: #FFFFFF;
						border-radius: 30rpx;
						font-size: 26rpx;
						color: #666666;
						transition: all 0.3s ease;
						box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.05);
						
						&.active {
							background: linear-gradient(135deg, #1E88E5, #3498DB);
							color: #fff;
					font-weight: 500;
							box-shadow: 0 4rpx 12rpx rgba(30, 136, 229, 0.2);
						}

						&:active {
							transform: scale(0.95);
						}
					}
				}
			}

			.input-group {
				background-color: #fff;
				border-radius: 16rpx;
				padding: 24rpx;
				margin-bottom: 20rpx;
				position: relative;
				box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);
				transition: all 0.3s ease;
				
				&:focus-within {
					box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.15);
					transform: translateY(-2rpx);
				}

				input {
					font-size: 32rpx;
					color: #333;
					width: 100%;
					padding-right: 80rpx;
				}

				.picker {
					display: flex;
					align-items: center;
					justify-content: space-between;
					font-size: 32rpx;
					color: #333;
				}

				&.content {
					min-height: 300rpx;

					textarea {
						width: 100%;
						min-height: 260rpx;
						font-size: 28rpx;
						color: #333;
						line-height: 1.6;
					}
				}

				.word-count {
					position: absolute;
					right: 24rpx;
					bottom: 24rpx;
					font-size: 24rpx;
					color: #999;
					transition: color 0.3s ease;
					
					&.has-content {
						color: #1E88E5;
					}
				}
			}

			.upload-section {
				background-color: #fff;
				border-radius: 16rpx;
				padding: 24rpx;
				margin-bottom: 30rpx;
				box-shadow: 0 4rpx 16rpx rgba(30, 136, 229, 0.1);
				
				.upload-header {
					display: flex;
					justify-content: space-between;
					align-items: center;
					margin-bottom: 20rpx;

				.upload-title {
					font-size: 28rpx;
					color: #333;
						font-weight: 600;
					}
					
					.upload-subtitle {
						font-size: 24rpx;
						color: #999;
					}
				}

				.image-list {
					display: flex;
					flex-wrap: wrap;
					gap: 20rpx;

					.image-item {
						width: 200rpx;
						height: 200rpx;
						position: relative;
						border-radius: 12rpx;
						overflow: hidden;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
						transition: all 0.3s ease;
						
						&:active {
							transform: scale(0.98);
						}

						image {
							width: 100%;
							height: 100%;
							object-fit: cover;
						}
						
						.image-mask {
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							bottom: 0;
							background: transparent;
							z-index: 1;
						}

						.delete-btn {
							position: absolute;
							top: 10rpx;
							right: 10rpx;
							width: 44rpx;
							height: 44rpx;
							background-color: rgba(0, 0, 0, 0.5);
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							z-index: 2;
							transition: all 0.3s ease;
							
							&:active {
								transform: scale(0.9);
								background-color: rgba(255, 0, 0, 0.7);
							}
						}
					}

					.upload-btn {
						width: 200rpx;
						height: 200rpx;
						background-color: rgba(255, 255, 255, 0.8);
						border-radius: 12rpx;
						display: flex;
						flex-direction: column;
						align-items: center;
						justify-content: center;
						border: 2rpx dashed rgba(30, 136, 229, 0.3);
						transition: all 0.3s ease;
						
						&:active {
							background-color: rgba(30, 136, 229, 0.1);
							transform: scale(0.98);
						}

						text {
							font-size: 24rpx;
							color: #1E88E5;
							margin-top: 10rpx;
						}
					}
				}
			}
			
			.submit-section {
				padding: 20rpx 0;
				
				.submit-button {
					width: 100%;
					height: 88rpx;
					border-radius: 44rpx;
					background-color: #e0e0e0;
					color: #999;
					font-size: 32rpx;
					font-weight: 600;
					display: flex;
					align-items: center;
					justify-content: center;
					transition: all 0.3s ease;
					border: none;
					
					&.active {
						background: linear-gradient(135deg, #1E88E5, #3498DB);
						color: #fff;
						box-shadow: 0 6rpx 20rpx rgba(30, 136, 229, 0.3);
						
						&:active {
							transform: scale(0.98);
							box-shadow: 0 4rpx 10rpx rgba(30, 136, 229, 0.2);
						}
					}
				}
			}
		}
	}
</style> 