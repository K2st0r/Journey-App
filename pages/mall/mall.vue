<template>
	<view class="mall-container">
		<!-- 顶部背景区域 -->
		<view class="header-bg">
			<image class="bg-image" src="/static/mall/mall.jpg" mode="aspectFill"></image>
			<view class="overlay"></view>
			<view class="wave-decoration"></view>
			<view class="title">日照好物</view>

			<!-- 搜索框 -->
			<view class="search-box" @tap="navigateToSearch">
				<uni-icons type="search" size="18" color="#999"></uni-icons>
				<view class="input-placeholder">搜索商品</view>
			</view>
		</view>

		<!-- 功能分类区 -->
		<view class="category-section">
			<view class="category-item" v-for="(item, index) in categories" :key="index"
				@tap="navigateToCategory(item.id)">
				<image :src="getImageUrl(item.image)" mode="aspectFit"></image>
				<text>{{ item.name }}</text>
			</view>
		</view>

		<!-- 加载提示 -->
		<view class="loading-container" v-if="isLoading">
			<view class="loading-spinner"></view>
			<text class="loading-text">加载中...</text>
		</view>

		<template v-else>
		<!-- 推荐商品区 -->
			<view class="recommend-section" v-if="hotProducts.length > 0">
			<view class="section-title">
				<text>热门推荐</text>
				<view class="more" @tap="navigateToMore('hot')">更多 <uni-icons type="right" size="14"
						color="#9E9E9E"></uni-icons></view>
			</view>

			<view class="product-list">
				<view class="product-item" v-for="(item, index) in hotProducts" :key="index"
					@tap="navigateToDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view class="product-info">
						<view class="product-name">{{ item.name }}</view>
						<view class="product-price">¥{{ item.price }}</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 特色商品区 -->
			<view class="feature-section" v-if="featureProducts.length > 0">
			<view class="section-title">
				<text>特色商品</text>
				<view class="more" @tap="navigateToMore('feature')">更多 <uni-icons type="right" size="14"
						color="#9E9E9E"></uni-icons></view>
			</view>

			<view class="feature-list">
				<view class="feature-item" v-for="(item, index) in featureProducts" :key="index"
					@tap="navigateToDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view class="feature-info">
						<view class="feature-name">{{ item.name }}</view>
							<view class="feature-desc">{{ item.description }}</view>
						<view class="feature-price">¥{{ item.price }}</view>
					</view>
				</view>
			</view>
		</view>

		<!-- 新品上架 -->
			<view class="new-section" v-if="newProducts.length > 0">
			<view class="section-title">
				<text>新品上架</text>
				<view class="more" @tap="navigateToMore('new')">更多 <uni-icons type="right" size="14"
						color="#9E9E9E"></uni-icons></view>
			</view>

			<view class="new-list">
				<view class="new-item" v-for="(item, index) in newProducts" :key="index"
					@tap="navigateToDetail(item.id)">
						<image :src="getImageUrl(item.image)" mode="aspectFill"></image>
					<view class="new-tag">新品</view>
					<view class="new-info">
						<view class="new-name">{{ item.name }}</view>
						<view class="new-price">¥{{ item.price }}</view>
					</view>
				</view>
			</view>
			</view>
		</template>

		<!-- 无数据提示 -->
		<view class="empty-tip" v-if="!isLoading && categories.length === 0 && hotProducts.length === 0 && featureProducts.length === 0 && newProducts.length === 0">
			<image src="/static/empty.png" mode="aspectFit"></image>
			<text>暂无商品数据</text>
			<view class="ocean-decoration"></view>
		</view>
	</view>
</template>

<script>
	import api from '@/api/index.js'

	export default {
		data() {
			return {
				categories: [],
				hotProducts: [],
				featureProducts: [],
				newProducts: [],
				isLoading: true,
				baseURL: 'https://api.zwolno.icu'
			}
		},
		onLoad() {
			console.log('==== 商城页面初始化 ====');
			console.log('页面环境信息:');
			// 输出设备信息
			const info = uni.getSystemInfoSync();
			console.log('设备信息:', {
				platform: info.platform,
				system: info.system,
				model: info.model,
				pixelRatio: info.pixelRatio,
				screenWidth: info.screenWidth,
				screenHeight: info.screenHeight
			});
			// 输出网络状态
			uni.getNetworkType({
				success: function (res) {
					console.log('网络状态:', res.networkType);
				}
			});
			
			console.log('API基础地址:', this.baseURL);
			
			// 添加请求拦截器调试
			const originalRequest = api.request;
			api.request = (options) => {
				console.log(`请求开始: [${options.method}] ${options.url}`);
				console.log('请求参数:', options.data || {});
				
				return originalRequest(options)
					.then(res => {
						console.log(`请求成功: [${options.method}] ${options.url}`);
						return res;
					})
					.catch(err => {
						console.error(`请求失败: [${options.method}] ${options.url}`, err);
						throw err;
					});
			};
			
			this.loadData();
		},
		// 下拉刷新
		onPullDownRefresh() {
			this.loadData(true);
		},
		methods: {
			// 加载所有数据
			loadData(isPullDown = false) {
				if (!isPullDown) {
					this.isLoading = true;
				}
				
				console.log('===== 商城页面数据加载开始 =====');
				console.log('baseURL:', this.baseURL);

				const promises = [
					this.loadCategories(),
					this.loadHotProducts(),
					this.loadFeatureProducts(),
					this.loadNewProducts()
				];

				Promise.all(promises)
					.then(() => {
						this.isLoading = false;
						console.log('===== 所有数据加载完成 =====');
						console.log('分类数量:', this.categories.length);
						console.log('热门商品数量:', this.hotProducts.length);
						console.log('特色商品数量:', this.featureProducts.length);
						console.log('新品数量:', this.newProducts.length);
						
						if (isPullDown) {
							uni.showToast({
								title: '刷新成功',
								icon: 'success'
							});
							uni.stopPullDownRefresh();
						}
					})
					.catch(err => {
						this.isLoading = false;
						console.error('===== 数据加载失败 =====', err);
						uni.showToast({
							title: '加载数据失败',
							icon: 'none'
						});
						if (isPullDown) {
							uni.stopPullDownRefresh();
						}
					});
			},
			
			// 加载分类数据
			loadCategories() {
				console.log('开始加载分类数据...');
				return api.product.getCategories()
					.then(res => {
						console.log('分类数据API响应:', res);
						if (res.code === 200 && res.data) {
							this.categories = res.data.map(item => ({
								id: item.id,
								name: item.name,
								image: item.image
							}));
							console.log('分类数据处理完成:', this.categories);
						} else {
							console.warn('分类数据响应异常:', res);
						}
					})
					.catch(err => {
						console.error('获取分类失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						// 如果API请求失败，使用默认数据
						console.log('使用默认分类数据');
						this.useDefaultCategories();
					});
			},
			
			// 加载热门商品
			loadHotProducts() {
				console.log('开始加载热门商品...');
				return api.product.getHotProducts(4)
					.then(res => {
						console.log('热门商品API响应:', res);
						if (res.code === 200 && res.data && res.data.list) {
							this.hotProducts = res.data.list;
							console.log('热门商品处理完成:', this.hotProducts);
						} else {
							console.warn('热门商品响应异常:', res);
						}
					})
					.catch(err => {
						console.error('获取热门商品失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						// 如果API请求失败，使用默认数据
						console.log('使用默认热门商品数据');
						this.useDefaultHotProducts();
					});
			},
			
			// 加载特色商品
			loadFeatureProducts() {
				console.log('开始加载特色商品...');
				return api.product.getFeatureProducts(2)
					.then(res => {
						console.log('特色商品API响应:', res);
						if (res.code === 200 && res.data && res.data.list) {
							this.featureProducts = res.data.list;
							console.log('特色商品处理完成:', this.featureProducts);
						} else {
							console.warn('特色商品响应异常:', res);
						}
					})
					.catch(err => {
						console.error('获取特色商品失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						// 如果API请求失败，使用默认数据
						console.log('使用默认特色商品数据');
						this.useDefaultFeatureProducts();
					});
			},
			
			// 加载新品
			loadNewProducts() {
				console.log('开始加载新品商品...');
				return api.product.getNewProducts(3)
					.then(res => {
						console.log('新品商品API响应:', res);
						if (res.code === 200 && res.data && res.data.list) {
							this.newProducts = res.data.list;
							console.log('新品商品处理完成:', this.newProducts);
						} else {
							console.warn('新品商品响应异常:', res);
						}
					})
					.catch(err => {
						console.error('获取新品失败:', err);
						console.log('错误详情:', err.response || err.message || err);
						// 如果API请求失败，使用默认数据
						console.log('使用默认新品数据');
						this.useDefaultNewProducts();
					});
			},
			
			// 使用默认分类数据（API请求失败时）
			useDefaultCategories() {
				console.log('加载默认分类数据');
				this.categories = [{
					id: 1,
					name: '特色非遗',
					image: '/static/mall/category-1.jpg'
				}, {
					id: 2,
					name: '特色美食',
					image: '/static/mall/category-2.png'
				}, {
					id: 3,
					name: '趣味文创',
					image: '/static/mall/category-3.jpg'
				}];
				console.log('默认分类数据加载完成:', this.categories);
			},
			
			// 使用默认热门商品数据（API请求失败时）
			useDefaultHotProducts() {
				console.log('加载默认热门商品数据');
				import('@/static/mock/mall.js').then(module => {
					this.hotProducts = module.hotProducts.slice(0, 4);
					console.log('默认热门商品数据加载完成:', this.hotProducts);
				});
			},
			
			// 使用默认特色商品数据（API请求失败时）
			useDefaultFeatureProducts() {
				console.log('加载默认特色商品数据');
				import('@/static/mock/mall.js').then(module => {
					this.featureProducts = module.featureProducts.slice(0, 2);
					console.log('默认特色商品数据加载完成:', this.featureProducts);
				});
			},
			
			// 使用默认新品数据（API请求失败时）
			useDefaultNewProducts() {
				console.log('加载默认新品数据');
				import('@/static/mock/mall.js').then(module => {
					this.newProducts = module.newProducts.slice(0, 3);
					console.log('默认新品数据加载完成:', this.newProducts);
				});
			},
			
			// 处理图片URL
			getImageUrl(image) {
				if (!image) {
					console.log('图片URL为空，使用默认图片');
					return '/static/default-product.png';
				}
				
				// 如果是完整URL，直接返回
				if (image.startsWith('http')) return image;
				
				// 如果是本地路径（以/static开头），直接返回
				if (image.startsWith('/static')) return image;
				
				// 否则拼接基础URL
				const fullUrl = `${this.baseURL}${image}`;
				console.log(`图片URL转换: ${image} => ${fullUrl}`);
				return fullUrl;
			},
			
			navigateToCategory(id) {
				uni.navigateTo({
					url: `/pages/mall/category?id=${id}`
				})
			},
			navigateToDetail(id) {
				uni.navigateTo({
					url: `/pages/mall/detail?id=${id}`
				})
			},
			navigateToMore(type) {
				uni.navigateTo({
					url: `/pages/mall/list?type=${type}`
				})
			},
			navigateToSearch(e) {
				console.log('跳转到搜索页面');
				uni.navigateTo({
					url: '/pages/mall/search'
				})
			}
		}
	}
</script>

<style lang="scss">
	.mall-container {
		background-color: #f8f8f8;
		min-height: 100vh;

		.header-bg {
			position: relative;
			height: 400rpx;
			overflow: hidden;

			.bg-image {
				width: 100%;
				height: 100%;
				object-fit: cover;
			}

			.overlay {
				position: absolute;
				top: 0;
				left: 0;
				right: 0;
				bottom: 0;
				background: linear-gradient(to bottom, rgba(33, 150, 243, 0.6), rgba(13, 71, 161, 0.8));
			}
			
			.wave-decoration {
				position: absolute;
				bottom: 0;
				left: 0;
				right: 0;
				height: 40rpx;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="white" fill-opacity="1" d="M0,192L60,181.3C120,171,240,149,360,149.3C480,149,600,171,720,192C840,213,960,235,1080,229.3C1200,224,1320,192,1380,176L1440,160L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z"></path></svg>');
				background-size: cover;
				background-position: center;
			}

			.title {
				position: absolute;
				top: 120rpx;
				left: 0;
				right: 0;
				text-align: center;
				font-size: 48rpx;
				color: #fff;
				font-weight: bold;
				text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
				font-family: "Microsoft YaHei", sans-serif;
				letter-spacing: 2px;
				animation: fadeInDown 0.8s ease-out;
			}

			.search-box {
				position: absolute;
				bottom: 40rpx;
				left: 30rpx;
				right: 30rpx;
				height: 80rpx;
				background-color: rgba(255, 255, 255, 0.9);
				border-radius: 40rpx;
				display: flex;
				align-items: center;
				padding: 0 30rpx;
				box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.15);
				transition: all 0.3s ease;
				z-index: 10;
				
				&:active {
					transform: scale(0.98);
					box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.1);
				}

				uni-icons {
					margin-right: 20rpx;
				}

				.input-placeholder {
					flex: 1;
					height: 80rpx;
					font-size: 28rpx;
					color: #9E9E9E;
					line-height: 80rpx;
				}
			}
		}

		.category-section {
			display: flex;
			justify-content: space-around;
			padding: 40rpx 20rpx;
			background-color: #fff;
			margin: 20rpx;
			border-radius: 12rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			position: relative;
			z-index: 1;

			.category-item {
				display: flex;
				flex-direction: column;
				align-items: center;
				width: 33.33%;
				transition: transform 0.3s ease;
				
				&:active {
					transform: scale(0.95);
				}

				image {
					width: 120rpx;
					height: 120rpx;
					border-radius: 60rpx;
					margin-bottom: 16rpx;
					box-shadow: 0 6rpx 16rpx rgba(33, 150, 243, 0.2);
					border: 2rpx solid rgba(255, 255, 255, 0.8);
					transition: transform 0.3s ease, box-shadow 0.3s ease;
				}

				text {
					font-size: 28rpx;
					color: #212121;
					font-weight: 500;
				}
			}
		}

		.section-title {
			display: flex;
			justify-content: space-between;
			align-items: center;
			padding: 30rpx 30rpx 20rpx;

			text {
				font-size: 32rpx;
				font-weight: bold;
				color: #212121;
				position: relative;
				padding-left: 20rpx;

				&::before {
					content: '';
					position: absolute;
					left: 0;
					top: 50%;
					transform: translateY(-50%);
					width: 8rpx;
					height: 32rpx;
					background: #2196F3;
					border-radius: 4rpx;
				}
			}

			.more {
				font-size: 24rpx;
				color: #9E9E9E;
				display: flex;
				align-items: center;
			}
		}

		.recommend-section {
			background-color: #fff;
			margin: 20rpx;
			border-radius: 12rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			padding-bottom: 20rpx;
			overflow: hidden;

			.product-list {
				display: flex;
				flex-wrap: wrap;
				padding: 0 15rpx;

				.product-item {
					width: calc(50% - 20rpx);
					margin: 10rpx;
					background-color: #fff;
					border-radius: 12rpx;
					overflow: hidden;
					box-shadow: 0 2rpx 10rpx rgba(0, 0, 0, 0.08);
					transition: transform 0.3s ease, box-shadow 0.3s ease;
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 6rpx 20rpx rgba(0, 0, 0, 0.12);
					}

					image {
						width: 100%;
						height: 300rpx;
						object-fit: cover;
					}

					.product-info {
						padding: 16rpx;

						.product-name {
							font-size: 28rpx;
							color: #212121;
							margin-bottom: 10rpx;
							overflow: hidden;
							text-overflow: ellipsis;
							white-space: nowrap;
						}

						.product-price {
							font-size: 32rpx;
							color: #FF9800;
							font-weight: bold;
						}
					}
				}
			}
		}

		.feature-section {
			background-color: #fff;
			margin: 20rpx;
			border-radius: 12rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			padding-bottom: 20rpx;

			.feature-list {
				padding: 0 20rpx;

				.feature-item {
					display: flex;
					margin-bottom: 30rpx;
					padding: 20rpx;
					background-color: #FFF8E1;
					border-radius: 12rpx;
					transition: transform 0.3s ease, box-shadow 0.3s ease;
					border-left: 3rpx solid #FF9800;
					
					&:active {
						transform: translateY(-2rpx);
						box-shadow: 0 6rpx 20rpx rgba(0, 0, 0, 0.12);
					}

					image {
						width: 200rpx;
						height: 200rpx;
						border-radius: 12rpx;
						object-fit: cover;
					}

					.feature-info {
						flex: 1;
						padding: 10rpx 20rpx;

						.feature-name {
							font-size: 30rpx;
							color: #212121;
							font-weight: bold;
							margin-bottom: 10rpx;
						}

						.feature-desc {
							font-size: 24rpx;
							color: #616161;
							margin-bottom: 20rpx;
							height: 80rpx;
							overflow: hidden;
							text-overflow: ellipsis;
							display: -webkit-box;
							-webkit-line-clamp: 2;
							-webkit-box-orient: vertical;
						}

						.feature-price {
							font-size: 32rpx;
							color: #FF9800;
							font-weight: bold;
						}
					}
				}
			}
		}

		.new-section {
			background-color: #fff;
			margin: 20rpx;
			border-radius: 12rpx;
			box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.08);
			padding-bottom: 20rpx;

			.new-list {
				display: flex;
				flex-wrap: wrap;
				padding: 0 10rpx;

				.new-item {
					width: calc(33.33% - 20rpx);
					margin: 10rpx;
					position: relative;
					transition: transform 0.3s ease;
					
					&:active {
						transform: scale(0.95);
					}

					image {
						width: 100%;
						height: 240rpx;
						border-radius: 12rpx;
						object-fit: cover;
						box-shadow: 0 4rpx 12rpx rgba(0, 0, 0, 0.1);
					}

					.new-tag {
						position: absolute;
						top: 10rpx;
						right: 10rpx;
						background-color: #2196F3;
						color: #fff;
						font-size: 20rpx;
						padding: 6rpx 12rpx;
						border-radius: 6rpx;
						box-shadow: 0 2rpx 6rpx rgba(33, 150, 243, 0.3);
					}

					.new-info {
						padding: 10rpx 0;

						.new-name {
							font-size: 24rpx;
							color: #212121;
							overflow: hidden;
							text-overflow: ellipsis;
							white-space: nowrap;
						}

						.new-price {
							font-size: 28rpx;
							color: #FF9800;
							font-weight: bold;
						}
					}
				}
			}
		}
		
		.loading-container {
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			padding: 100rpx 0;
			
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
		
		.empty-tip {
			display: flex;
			flex-direction: column;
			align-items: center;
			padding: 100rpx 0;
			position: relative;
			
			image {
				width: 200rpx;
				height: 200rpx;
				margin-bottom: 20rpx;
			}
			
			text {
				color: #9E9E9E;
				font-size: 28rpx;
			}
			
			.ocean-decoration {
				position: absolute;
				bottom: 0;
				left: 0;
				right: 0;
				height: 100rpx;
				background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%232196F3" fill-opacity="0.1" d="M0,160L48,186.7C96,213,192,267,288,261.3C384,256,480,192,576,186.7C672,181,768,235,864,234.7C960,235,1056,181,1152,170.7C1248,160,1344,192,1392,208L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
				background-size: cover;
				opacity: 0.5;
			}
		}
		
		@keyframes spin {
			0% { transform: rotate(0deg); }
			100% { transform: rotate(360deg); }
		}
		
		@keyframes fadeInDown {
			from {
				opacity: 0;
				transform: translateY(-20px);
			}
			to {
				opacity: 1;
				transform: translateY(0);
			}
		}
	}
</style>