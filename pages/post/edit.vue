<template>
	<view class="edit-post">
		<!-- 顶部导航栏 -->
		<view class="nav-bar" :style="{ paddingTop: statusBarHeight + 'px' }">
			<view class="left" @tap="goBack">
				<uni-icons type="left" size="20" color="#333"></uni-icons>
			</view>
			<view class="title">编辑帖子</view>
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
						:class="['category-item', selectedCategory && selectedCategory.id === category.id ? 'active' : '']"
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
					v-model="postForm.title" 
					placeholder="请输入标题（必填）" 
					maxlength="50" 
				/>
				<text :class="['word-count', postForm.title.length > 0 ? 'has-content' : '']">{{ postForm.title.length }}/50</text>
			</view>

			<!-- 内容输入 -->
			<view class="input-group content">
				<textarea 
					v-model="postForm.content" 
					placeholder="分享你的想法和经历...（必填）" 
					maxlength="1000" 
					auto-height
				/>
				<text :class="['word-count', postForm.content.length > 0 ? 'has-content' : '']">{{ postForm.content.length }}/1000</text>
			</view>

			<!-- 图片上传 -->
			<view class="upload-section">
				<view class="upload-header">
					<view class="upload-title">添加图片</view>
					<view class="upload-subtitle">最多可添加9张图片</view>
				</view>
				<view class="image-list">
					<view class="image-item" v-for="(image, index) in postForm.images" :key="index">
						<image :src="image" mode="aspectFill"></image>
						<view class="delete-btn" @tap.stop="removeImage(index)">
							<uni-icons type="trash" size="16" color="#fff"></uni-icons>
						</view>
						<view class="image-mask" @tap.stop="previewImage(image)"></view>
					</view>
					<view class="upload-btn" @tap="chooseImage" v-if="postForm.images.length < 9">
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
					@tap="submitEdit"
				>
					保存修改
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
				postId: null,
				categories: [],
				selectedCategory: null,
				postForm: {
					title: '',
					content: '',
					categoryId: null,
					userId: null,
					images: []
				},
				userInfo: null,
				isLoading: false,
				statusBarHeight: 20
			};
		},
		computed: {
			canSubmit() {
				return this.postForm.title.trim() &&
					this.postForm.content.trim() &&
					this.postForm.categoryId &&
					this.postForm.userId;
			}
		},
		onLoad(options) {
			if (options.id) {
				this.postId = options.id;
			}
			
			this.getUserInfo();
			this.loadCategories();
			this.getStatusBarHeight();
			
			// 如果有帖子ID，则加载详情
			if (this.postId) {
				this.loadPostDetail();
			}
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
						this.postForm.userId = this.userInfo.id;
					} else {
						uni.showModal({
							title: '提示',
							content: '请先登录',
							showCancel: false,
							success: () => {
								uni.navigateBack();
							}
						});
					}
				} catch (e) {
					console.error('获取用户信息失败:', e);
				}
			},

			// 加载帖子详情
			async loadPostDetail() {
				this.isLoading = true;
				uni.showLoading({
					title: '加载中...'
				});

				try {
					const res = await api.forum.getPostDetail(this.postId);
					console.log('帖子详情:', res);
					
					if (res && res.code === 200 && res.data) {
						const post = res.data;
						
						// 处理图片数据
						let images = [];
						if (post.images) {
							try {
								if (typeof post.images === 'string') {
									images = JSON.parse(post.images);
								} else if (Array.isArray(post.images)) {
									images = post.images;
								}
							} catch (error) {
								console.error('解析图片数据失败:', error);
							}
						}
						
						// 设置表单数据
						this.postForm = {
							title: post.title || '',
							content: post.content || '',
							categoryId: post.category_id,
							userId: post.user_id,
							images: images || []
						};
						
						// 检查是否有权限编辑
						if (this.userInfo.id != post.user_id) {
							uni.showModal({
								title: '提示',
								content: '您无权编辑此帖子',
								showCancel: false,
								success: () => {
									uni.navigateBack();
								}
							});
							return;
						}
						
						// 更新选中的分类
						this.loadCategories(() => {
							this.selectedCategory = this.categories.find(c => c.id == post.category_id);
						});
					} else {
						uni.showToast({
							title: '获取帖子失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('获取帖子详情失败:', error);
					uni.showToast({
						title: '网络请求失败',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
					uni.hideLoading();
				}
			},

			// 加载分类列表
			async loadCategories(callback) {
				try {
					const res = await api.forum.getForumCategories();
					if (res && res.code === 200 && res.data) {
						// 过滤掉id为0或名称为"全部"的分类
						this.categories = res.data.filter(category => {
							return category.id !== 0 && category.name !== '全部';
						});
						// 如果有回调函数，则执行
						if (typeof callback === 'function') {
							callback();
						}
					}
				} catch (error) {
					console.error('获取分类失败:', error);
					uni.showToast({
						title: '获取分类失败',
						icon: 'none'
					});
				}
			},

			// 选择分类
			selectCategory(category, index) {
				this.selectedCategory = category;
				this.postForm.categoryId = category.id;
			},

			// 分类选择改变（兼容旧方法）
			onCategoryChange(e) {
				const index = e.detail.value;
				this.selectedCategory = this.categories[index];
				this.postForm.categoryId = this.selectedCategory.id;
			},
			
			// 选择图片
			chooseImage() {
				if (this.postForm.images.length >= 9) {
					uni.showToast({
						title: '最多上传9张图片',
						icon: 'none'
					});
					return;
				}
				
				uni.chooseImage({
					count: 9 - this.postForm.images.length,
					sizeType: ['compressed'],
					sourceType: ['album', 'camera'],
					success: (res) => {
						// 依次上传图片
						this.uploadImages(res.tempFilePaths);
					}
				});
			},
			
			// 上传图片
			async uploadImages(tempFilePaths) {
				if (!tempFilePaths || !tempFilePaths.length) return;
				
				uni.showLoading({
					title: '上传中...',
					mask: true
				});
				
				try {
					for (let i = 0; i < tempFilePaths.length; i++) {
						const filePath = tempFilePaths[i];
						// 更新上传进度
						uni.showLoading({
							title: `上传中(${i+1}/${tempFilePaths.length})`,
						});
						
						// 调用上传API
						const result = await api.forum.uploadImage(filePath);
						if (result && result.url) {
							// 添加到图片列表
							this.postForm.images.push(result.url);
						} else {
							throw new Error('上传失败');
						}
					}
					
					uni.hideLoading();
					uni.showToast({
						title: '上传成功',
						icon: 'success'
					});
				} catch (error) {
					uni.hideLoading();
					console.error('上传图片失败:', error);
					uni.showToast({
						title: '部分图片上传失败',
						icon: 'none'
					});
				}
			},
			
			// 移除图片
			removeImage(index) {
				uni.showModal({
					title: '提示',
					content: '确定要删除这张图片吗？',
					success: (res) => {
						if (res.confirm) {
							this.postForm.images.splice(index, 1);
						}
					}
				});
			},
			
			// 预览图片
			previewImage(current) {
				uni.previewImage({
					urls: this.postForm.images,
					current: current
				});
			},

			// 返回上一页
			goBack() {
				uni.navigateBack();
			},

			// 提交编辑
			async submitEdit() {
				if (!this.canSubmit) {
					uni.showToast({
						title: '请完善表单信息',
						icon: 'none'
					});
					return;
				}
				
				if (this.isLoading) return;
				this.isLoading = true;

				uni.showLoading({
					title: '提交中...'
				});

				try {
					// 准备请求数据
					const requestData = {
						id: this.postId,
						title: this.postForm.title,
						content: this.postForm.content,
						categoryId: this.postForm.categoryId,
						userId: this.postForm.userId,
						images: this.postForm.images
					};
					
					// 调用API更新帖子
					const res = await api.forum.updatePost(requestData);
					
					if (res && res.code === 200) {
						uni.showToast({
							title: '更新成功',
							icon: 'success'
						});
						// 返回详情页并刷新
						setTimeout(() => {
							uni.navigateBack();
						}, 1500);
					} else {
						uni.showToast({
							title: res?.msg || '更新失败',
							icon: 'none'
						});
					}
				} catch (error) {
					console.error('更新帖子失败:', error);
					uni.showToast({
						title: '网络请求失败',
						icon: 'none'
					});
				} finally {
					this.isLoading = false;
					uni.hideLoading();
				}
			}
		}
	}
</script>

<style lang="scss">
	.edit-post {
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