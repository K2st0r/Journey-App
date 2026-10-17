<template>
	<view class="culture-activities">
		<!-- 标题栏 -->
		<view class="header">
			<view class="title">
				<text class="main-title">文化活动</text>
				<text class="sub-title">体验当地非遗文化</text>
			</view>
			<view class="more-link" @tap="viewAllActivities">
				<text>查看全部</text>
				<uni-icons type="right" size="16" color="#8B4513"></uni-icons>
			</view>
		</view>
		
		<!-- 地址选择器 -->
		<view class="location-picker" @tap="openCitySelector">
			<text class="location-icon">📍</text>
			<text class="location-name">{{ currentCity }}</text>
			<text class="location-arrow">▼</text>
			<text class="search-btn" @tap.stop="navigateToSearch">搜索活动</text>
		</view>
		
		<!-- 活动类型选择 -->
		<scroll-view class="activity-types" scroll-x="true" show-scrollbar="false">
			<view 
				v-for="(type, index) in activityTypes" 
				:key="index" 
				:class="['type-item', { active: currentType === type.id }]"
				@tap="selectType(type.id)"
			>
				<image class="type-icon" :src="type.icon" mode="aspectFit"></image>
				<text class="type-name">{{ type.name }}</text>
			</view>
		</scroll-view>
		
		<!-- 热门活动轮播 -->
		<swiper class="activities-swiper" circular indicator-dots autoplay :interval="4000" :duration="500" indicator-active-color="#8B4513" indicator-color="rgba(255, 255, 255, 0.6)">
			<swiper-item v-for="(activity, index) in featuredActivities" :key="index" @tap="viewActivityDetail(activity.id)">
				<view class="swiper-item">
					<image class="activity-image" :src="activity.image" mode="aspectFill"></image>
					<view class="activity-info">
						<view class="activity-tag">{{ activity.tag }}</view>
						<view class="activity-title">{{ activity.name }}</view>
						<view class="activity-date">{{ activity.dateString }}</view>
					</view>
				</view>
			</swiper-item>
		</swiper>
		
		<!-- 附近活动列表 -->
		<view class="nearby-section">
			<view class="section-title">附近活动</view>
			<view class="activity-item" v-for="(activity, index) in nearbyActivities" :key="index" @tap="viewActivityDetail(activity.id)">
				<image class="activity-image" :src="activity.image" mode="aspectFill"></image>
				<view class="activity-info">
					<view class="activity-title">{{ activity.name }}</view>
					<view class="activity-address">{{ activity.address }}</view>
					<view class="activity-date">{{ activity.dateString }}</view>
					<view class="activity-meta">
						<view class="activity-distance">
							<text class="distance-icon">📍</text>
							<text>{{ activity.distance }}km</text>
						</view>
						<view class="navigate-btn" @tap.stop="navigateToActivity(activity)">
							<text>导航</text>
						</view>
					</view>
				</view>
			</view>
			
			<!-- 加载更多按钮 -->
			<view class="view-more" @tap="viewAllActivities">
				<text>查看更多文化活动</text>
				<uni-icons type="right" size="14" color="#8B4513"></uni-icons>
			</view>
		</view>
		
		<!-- 城市选择弹窗 -->
		<view class="city-picker-popup" v-if="showCitySelector">
			<view class="popup-mask" @tap="hideCityPicker"></view>
			<view class="popup-content">
				<view class="popup-header">
					<text class="popup-title">选择城市</text>
					<text class="close-btn" @tap="hideCityPicker">×</text>
				</view>
				<view class="current-location-btn" @tap="useCurrentLocation">
					<text class="location-icon">📍</text>
					<text>使用当前位置</text>
				</view>
				<scroll-view class="city-list" scroll-y="true">
					<view class="hot-cities">
						<text class="list-title">热门城市</text>
						<view class="city-grid">
							<view 
								v-for="(city, index) in hotCities" 
								:key="index" 
								class="city-item"
								@tap="selectCity(city)"
							>
								{{ city }}
							</view>
						</view>
					</view>
				</scroll-view>
			</view>
		</view>
		
		<!-- 地图弹窗 -->
		<view class="map-popup" v-if="showMapPopup">
			<view class="popup-mask" @tap="closeMapPopup"></view>
			<view class="map-container">
				<view class="map-header">
					<text class="map-title">{{ mapLocation.name }}</text>
					<view class="close-btn" @tap="closeMapPopup">✕</view>
				</view>
				<map 
					id="activityMap" 
					class="location-map" 
					:latitude="mapLocation.latitude" 
					:longitude="mapLocation.longitude"
					:markers="mapMarkers" 
					scale="14" 
					show-location 
					type="amap" 
					:style="{height: '100%'}"
				></map>
				<view class="map-footer">
					<text class="address">{{ mapLocation.address }}</text>
					<button class="navigation-btn" @tap="openSystemMap">导航到此处</button>
				</view>
			</view>
		</view>
	</view>
</template>

<script>
export default {
	data() {
		return {
			currentCity: '太原市',
			currentType: 0,
			showCitySelector: false,
			showMapPopup: false,
			mapLocation: {
				name: '',
				address: '',
				latitude: 37.87059,
				longitude: 112.548879
			},
			mapMarkers: [],
			activityTypes: [
				{
					id: 0,
					name: '全部',
					icon: '/static/culture/type-all.png'
				},
				{
					id: 1,
					name: '展览',
					icon: '/static/culture/type-exhibition.png'
				},
				{
					id: 2,
					name: '非遗体验',
					icon: '/static/culture/type-heritage.png'
				},
				{
					id: 3,
					name: '传统表演',
					icon: '/static/culture/type-performance.png'
				},
				{
					id: 4,
					name: '讲座',
					icon: '/static/culture/type-lecture.png'
				},
				{
					id: 5,
					name: '手工坊',
					icon: '/static/culture/type-workshop.png'
				}
			],
			hotCities: ['北京', '上海', '广州', '深圳', '杭州', '成都', '重庆', '西安', '太原'],
			featuredActivities: [
				{
					id: 1,
					name: '古建筑探访活动',
					tag: '文化遗产',
					dateString: '10月15日 09:00',
					image: '/static/culture/activity1.jpg'
				},
				{
					id: 2,
					name: '木雕技艺传承工作坊',
					tag: '非遗体验',
					dateString: '10月18日 14:00',
					image: '/static/culture/activity2.jpg'
				},
				{
					id: 3,
					name: '古城文化巡礼',
					tag: '特色导览',
					dateString: '10月20日-10月22日',
					image: '/static/culture/activity3.jpg'
				}
			],
			nearbyActivities: [
				{
					id: 1,
					name: '古建筑探访活动',
					address: '',
					dateString: '10月15日 09:00',
					distance: '5.2',
					image: '/static/culture/activity1.jpg',
					latitude: ,
					longitude: 
				},
				{
					id: 2,
					name: '木雕技艺传承工作坊',
					address: '',
					dateString: '10月18日 14:00',
					distance: '3.7',
					image: '/static/culture/activity2.jpg',
					latitude: ,
					longitude: 
				}
			]
		};
	},
	mounted() {
		// 获取当前位置
		this.getCurrentLocationCity();
		
		// 获取附近活动
		this.fetchNearbyActivities();
	},
	methods: {
		// 查看全部活动
		viewAllActivities() {
			uni.navigateTo({
				url: '/pages/culture/activities'
			});
		},
		
		// 显示城市选择器
		openCitySelector() {
			this.showCitySelector = true;
		},
		
		// 隐藏城市选择器
		hideCityPicker() {
			this.showCitySelector = false;
		},
		
		// 导航到搜索页面
		navigateToSearch() {
			uni.navigateTo({
				url: '/pages/search/index?type=culture'
			});
		},
		
		// 选择活动类型
		selectType(typeId) {
			this.currentType = typeId;
			this.fetchNearbyActivities();
		},
		
		// 查看活动详情
		viewActivityDetail(activityId) {
			uni.navigateTo({
				url: `/pages/culture/detail?id=${activityId}`
			});
		},
		
		// 刷新位置信息
		refreshLocation() {
			this.getCurrentLocationCity();
		},
		
		// 获取当前位置城市
		getCurrentLocationCity() {
			uni.getLocation({
				type: 'gcj02',
				success: (res) => {
					console.log('当前位置:', res);
					// 模拟根据坐标获取城市名称
					// 实际应用中可以使用高德或其他地图API的逆地理编码功能
					this.currentCity = '太原市';
				},
				fail: (err) => {
					console.error('获取位置失败:', err);
				}
			});
		},
		
		// 使用当前位置
		useCurrentLocation() {
			uni.showLoading({
				title: '定位中...'
			});
			
			setTimeout(() => {
				this.currentCity = '太原市';
				this.hideCityPicker();
				this.fetchNearbyActivities();
				
				uni.hideLoading();
				uni.showToast({
					title: '位置已更新',
					icon: 'success'
				});
			}, 1000);
		},
		
		// 选择城市
		selectCity(city) {
			this.currentCity = city;
			this.hideCityPicker();
			this.fetchNearbyActivities();
			
			uni.showToast({
				title: `已切换到${city}`,
				icon: 'none'
			});
		},
		
		// 获取附近活动
		fetchNearbyActivities() {
			// 模拟API请求获取附近活动数据
			// 实际项目中这里应调用后端API
			console.log(`获取${this.currentCity}附近的活动，类型ID: ${this.currentType}`);
			
			// 模拟数据加载
			// 真实场景下这里应该是调用API获取数据
		},
		
		// 导航到活动地点
		navigateToActivity(activity) {
			// 设置地图位置
			this.mapLocation = {
				name: activity.name,
				address: activity.address,
				latitude: activity.latitude,
				longitude: activity.longitude
			};
			
			// 设置地图标记
			this.mapMarkers = [{
				id: 1,
				latitude: activity.latitude,
				longitude: activity.longitude,
				title: activity.name,
				iconPath: '/static/index/marker1.png',
				width: 32,
				height: 32,
				callout: {
					content: activity.name,
					color: '#ffffff',
					fontSize: 14,
					borderRadius: 4,
					bgColor: '#8B4513',
					padding: 5,
					display: 'ALWAYS'
				}
			}];
			
			// 显示地图弹窗
			this.showMapPopup = true;
		},
		
		// 关闭地图弹窗
		closeMapPopup() {
			this.showMapPopup = false;
		},
		
		// 打开系统地图进行导航
		openSystemMap() {
			uni.openLocation({
				latitude: this.mapLocation.latitude,
				longitude: this.mapLocation.longitude,
				name: this.mapLocation.name,
				address: this.mapLocation.address,
				success: () => {
					console.log('地图打开成功');
				},
				fail: (err) => {
					console.error('地图打开失败', err);
					uni.showToast({
						title: '地图打开失败',
						icon: 'none'
					});
				}
			});
		}
	}
};
</script>

<style lang="scss">
.culture-activities {
	background-color: #FFFFFF;
	padding: 30px 0;
	margin: 0 30rpx 40rpx;
	border-radius: 30rpx;
	overflow: hidden;
	box-shadow: 0 15rpx 40rpx rgba(139, 69, 19, 0.12);
	position: relative;
	
	/* 增加装饰元素 */
	&::before {
		content: '';
		position: absolute;
		top: 0;
		left: 0;
		width: 100%;
		height: 8rpx;
		background: linear-gradient(to right, #8B4513, #D2691E);
	}
	
	/* 背景纹理装饰 */
	&::after {
		content: '';
		position: absolute;
		top: 0;
		right: 0;
		width: 200rpx;
		height: 200rpx;
		background: radial-gradient(circle at center, 
			rgba(139, 69, 19, 0.08), 
			rgba(139, 69, 19, 0.04) 50%, 
			transparent 70%);
		opacity: 0.7;
		z-index: 0;
	}
	
	/* 标题栏 */
	.header {
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 0 40rpx;
		margin-bottom: 30rpx;
		position: relative;
		z-index: 1;
		
		.title {
			.main-title {
				font-size: 44rpx;
				font-weight: bold;
				color: #333;
				margin-bottom: 10rpx;
				display: block;
				position: relative;
				text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.08);
				
				&::after {
					content: '';
					position: absolute;
					bottom: -10rpx;
					left: 0;
					width: 50rpx;
					height: 6rpx;
					background: linear-gradient(to right, #8B4513, #D2691E);
					border-radius: 3rpx;
				}
			}
			
			.sub-title {
				font-size: 28rpx;
				color: #888;
				display: block;
				margin-top: 16rpx;
			}
		}
		
		.more-link {
			display: flex;
			align-items: center;
			padding: 12rpx 24rpx;
			background: linear-gradient(to right, rgba(139, 69, 19, 0.12), rgba(139, 69, 19, 0.06));
			border-radius: 30rpx;
			transition: all 0.35s ease;
			box-shadow: 0 6rpx 16rpx rgba(139, 69, 19, 0.12);
			
			text {
				font-size: 28rpx;
				color: #8B4513;
				font-weight: 500;
				margin-right: 8rpx;
			}
			
			&:active {
				background: linear-gradient(to right, rgba(139, 69, 19, 0.18), rgba(139, 69, 19, 0.12));
				transform: scale(0.95);
				box-shadow: 0 4rpx 12rpx rgba(139, 69, 19, 0.08);
			}
		}
	}
	
	/* 地址选择器 */
	.location-picker {
		display: flex;
		align-items: center;
		padding: 0 40rpx;
		margin-bottom: 35rpx;
		position: relative;
		z-index: 1;
		
		.location-icon {
			font-size: 36rpx;
			margin-right: 12rpx;
			color: #8B4513;
			text-shadow: 0 2rpx 4rpx rgba(139, 69, 19, 0.2);
		}
		
		.location-name {
			font-size: 30rpx;
			color: #333;
			font-weight: 500;
			margin-right: 8rpx;
		}
		
		.location-arrow {
			font-size: 22rpx;
			color: #999;
			margin-right: 30rpx;
			transition: transform 0.3s ease;
		}
		
		&:active .location-arrow {
			transform: rotate(180deg);
		}
		
		.search-btn {
			margin-left: auto;
			background-color: #f8f5f0;
			padding: 12rpx 28rpx;
			border-radius: 30rpx;
			font-size: 28rpx;
			color: #666;
			transition: all 0.35s ease;
			box-shadow: 0 6rpx 15rpx rgba(0, 0, 0, 0.06);
			border: 1px solid rgba(139, 69, 19, 0.08);
			
			&:active {
				background-color: #f0ece5;
				transform: scale(0.95);
				box-shadow: 0 4rpx 10rpx rgba(0, 0, 0, 0.04);
			}
		}
	}
	
	/* 活动类型选择器 */
	.activity-types {
		white-space: nowrap;
		padding: 0 20rpx;
		margin-bottom: 40rpx;
		position: relative;
		z-index: 1;
		
		&::after {
			content: '';
			position: absolute;
			top: 45%;
			left: 40rpx;
			right: 40rpx;
			height: 1px;
			background: linear-gradient(to right, 
				transparent, 
				rgba(139, 69, 19, 0.1), 
				transparent);
			z-index: -1;
		}
		
		.type-item {
			display: inline-block;
			margin-right: 30rpx;
			text-align: center;
			transition: all 0.35s ease;
			
			.type-icon {
				width: 100rpx;
				height: 100rpx;
				background-color: #f8f5f0;
				border-radius: 50%;
				margin-bottom: 12rpx;
				padding: 24rpx;
				transition: all 0.35s ease;
				box-shadow: 0 10rpx 20rpx rgba(139, 69, 19, 0.1);
				position: relative;
				overflow: hidden;
				
				/* 图标光效 */
				&::after {
					content: '';
					position: absolute;
					top: -50%;
					left: -50%;
					width: 200%;
					height: 200%;
					background: radial-gradient(ellipse at center, 
						rgba(255, 255, 255, 0.6) 0%, 
						transparent 70%);
					transform: scale(1.5);
					opacity: 0;
					transition: opacity 0.5s ease, transform 0.5s ease;
				}
			}
			
			.type-name {
				font-size: 26rpx;
				color: #666;
				transition: all 0.35s ease;
			}
			
			&.active {
				.type-icon {
					background: linear-gradient(135deg, rgba(139, 69, 19, 0.15), rgba(139, 69, 19, 0.08));
					transform: translateY(-8rpx);
					box-shadow: 0 15rpx 25rpx rgba(139, 69, 19, 0.18);
					
					&::after {
						opacity: 1;
						transform: scale(1);
					}
				}
				
				.type-name {
					color: #8B4513;
					font-weight: bold;
					transform: scale(1.05);
				}
			}
			
			&:active:not(.active) {
				transform: scale(0.92);
				
				.type-icon {
					background-color: rgba(139, 69, 19, 0.05);
					box-shadow: 0 8rpx 15rpx rgba(139, 69, 19, 0.08);
				}
			}
		}
	}
	
	/* 活动轮播 */
	.activities-swiper {
		height: 380rpx;
		margin-bottom: 45rpx;
		position: relative;
		z-index: 1;
		
		.swiper-item {
			position: relative;
			height: 100%;
			padding: 0 40rpx;
			
			.activity-image {
				width: 100%;
				height: 100%;
				object-fit: cover;
				border-radius: 24rpx;
				box-shadow: 0 15rpx 40rpx rgba(0, 0, 0, 0.2);
				transition: transform 0.6s ease;
			}
			
			.activity-info {
				position: absolute;
				bottom: 0;
				left: 40rpx;
				right: 40rpx;
				background: linear-gradient(to top, rgba(0, 0, 0, 0.85), rgba(0, 0, 0, 0.4), transparent);
				padding: 80rpx 30rpx 30rpx;
				border-bottom-left-radius: 24rpx;
				border-bottom-right-radius: 24rpx;
				transform: translateY(0);
				transition: transform 0.4s ease;
				
				.activity-tag {
					display: inline-block;
					background: linear-gradient(135deg, #8B4513, #D2691E);
					color: #fff;
					font-size: 22rpx;
					padding: 8rpx 20rpx;
					border-radius: 20rpx;
					margin-bottom: 14rpx;
					box-shadow: 0 6rpx 12rpx rgba(0, 0, 0, 0.3);
					font-weight: 500;
				}
				
				.activity-title {
					font-size: 36rpx;
					color: #fff;
					font-weight: bold;
					margin-bottom: 14rpx;
					text-shadow: 0 4rpx 8rpx rgba(0, 0, 0, 0.6);
				}
				
				.activity-date {
					font-size: 26rpx;
					color: rgba(255, 255, 255, 0.95);
					display: flex;
					align-items: center;
					text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.4);
					
					&::before {
						content: '📅';
						margin-right: 10rpx;
					}
				}
			}
			
			&:active {
				.activity-image {
					transform: scale(0.98);
				}
				
				.activity-info {
					transform: translateY(-10rpx);
				}
			}
		}
	}
	
	/* 附近活动列表 */
	.nearby-section {
		padding: 0 40rpx;
		position: relative;
		z-index: 1;
		
		.section-title {
			font-size: 36rpx;
			font-weight: bold;
			color: #333;
			margin-bottom: 30rpx;
			position: relative;
			padding-left: 24rpx;
			
			&::before {
				content: '';
				position: absolute;
				left: 0;
				top: 8rpx;
				width: 10rpx;
				height: 36rpx;
				background: linear-gradient(to bottom, #8B4513, #D2691E);
				border-radius: 5rpx;
			}
		}
		
		.activity-item {
			display: flex;
			margin-bottom: 35rpx;
			background-color: #fff;
			border-radius: 20rpx;
			overflow: hidden;
			box-shadow: 0 10rpx 25rpx rgba(0, 0, 0, 0.08);
			transition: all 0.35s ease;
			border: 1px solid rgba(139, 69, 19, 0.05);
			position: relative;
			
			/* 装饰元素 */
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 0;
				width: 100%;
				height: 100%;
				background: linear-gradient(135deg,
					rgba(139, 69, 19, 0.02) 0%,
					transparent 50%);
				z-index: 0;
			}
			
			&:active {
				transform: scale(0.97) translateY(4rpx);
				box-shadow: 0 6rpx 15rpx rgba(0, 0, 0, 0.05);
			}
			
			.activity-image {
				width: 220rpx;
				height: 220rpx;
				object-fit: cover;
				flex-shrink: 0;
				transition: transform 0.5s ease;
			}
			
			.activity-info {
				flex: 1;
				padding: 24rpx;
				position: relative;
				z-index: 1;
				
				.activity-title {
					font-size: 32rpx;
					font-weight: bold;
					color: #333;
					margin-bottom: 12rpx;
					line-height: 1.3;
				}
				
				.activity-address {
					font-size: 26rpx;
					color: #666;
					margin-bottom: 10rpx;
					display: -webkit-box;
					-webkit-line-clamp: 1;
					-webkit-box-orient: vertical;
					overflow: hidden;
					
					&::before {
						content: '📍';
						margin-right: 8rpx;
					}
				}
				
				.activity-date {
					font-size: 26rpx;
					color: #8B4513;
					margin-bottom: 20rpx;
					
					&::before {
						content: '📅';
						margin-right: 8rpx;
					}
				}
				
				.activity-meta {
					display: flex;
					justify-content: space-between;
					align-items: center;
					
					.activity-distance {
						display: flex;
						align-items: center;
						
						.distance-icon {
							font-size: 26rpx;
							margin-right: 8rpx;
							color: #999;
						}
						
						text {
							font-size: 26rpx;
							color: #999;
						}
					}
					
					.navigate-btn {
						background: linear-gradient(to right, rgba(139, 69, 19, 0.12), rgba(139, 69, 19, 0.06));
						color: #8B4513;
						font-size: 26rpx;
						font-weight: 500;
						padding: 8rpx 24rpx;
						border-radius: 30rpx;
						transition: all 0.3s ease;
						box-shadow: 0 4rpx 12rpx rgba(139, 69, 19, 0.08);
						
						&:active {
							background: linear-gradient(to right, rgba(139, 69, 19, 0.18), rgba(139, 69, 19, 0.12));
							transform: scale(0.95);
							box-shadow: 0 2rpx 8rpx rgba(139, 69, 19, 0.05);
						}
					}
				}
			}
		}
		
		.view-more {
			display: flex;
			align-items: center;
			justify-content: center;
			margin-top: 15rpx;
			padding: 25rpx 0;
			transition: all 0.35s ease;
			position: relative;
			
			&::before {
				content: '';
				position: absolute;
				top: 0;
				left: 30%;
				right: 30%;
				height: 1px;
				background: linear-gradient(to right, 
					transparent, 
					rgba(139, 69, 19, 0.15), 
					transparent);
			}
			
			text {
				font-size: 30rpx;
				color: #8B4513;
				font-weight: 500;
				margin-right: 10rpx;
			}
			
			&:active {
				transform: scale(0.95);
			}
		}
	}
	
	/* 城市选择弹窗 */
	.city-picker-popup {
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
			background-color: rgba(0, 0, 0, 0.6);
			backdrop-filter: blur(4px);
		}
		
		.popup-content {
			position: absolute;
			left: 0;
			right: 0;
			bottom: 0;
			background-color: #fff;
			border-radius: 40rpx 40rpx 0 0;
			padding-bottom: 40px;
			max-height: 70%;
			display: flex;
			flex-direction: column;
			box-shadow: 0 -20rpx 40rpx rgba(0, 0, 0, 0.15);
			animation: slideUp 0.3s ease-out;
			
			.popup-header {
				display: flex;
				justify-content: space-between;
				align-items: center;
				padding: 25px 20px 20px;
				border-bottom: 1px solid #f0f0f0;
				
				.popup-title {
					font-size: 38rpx;
					font-weight: bold;
					color: #333;
				}
				
				.close-btn {
					font-size: 48rpx;
					color: #666;
					width: 70rpx;
					height: 70rpx;
					display: flex;
					align-items: center;
					justify-content: center;
					border-radius: 35rpx;
					background-color: #f5f5f5;
					transition: all 0.3s ease;
					
					&:active {
						background-color: #eeeeee;
						transform: scale(0.9);
					}
				}
			}
			
			.current-location-btn {
				display: flex;
				align-items: center;
				padding: 20px;
				border-bottom: 1px solid #f0f0f0;
				transition: all 0.3s ease;
				
				&:active {
					background-color: #f8f5f0;
				}
				
				.location-icon {
					margin-right: 12px;
					font-size: 36rpx;
					color: #8B4513;
				}
				
				text {
					font-size: 34rpx;
					color: #8B4513;
					font-weight: 500;
				}
			}
			
			.city-list {
				flex: 1;
				padding: 20px;
				
				.list-title {
					font-size: 30rpx;
					color: #999;
					margin-bottom: 15px;
					display: block;
					position: relative;
					padding-left: 16rpx;
					
					&::before {
						content: '';
						position: absolute;
						left: 0;
						top: 50%;
						transform: translateY(-50%);
						width: 6rpx;
						height: 28rpx;
						background-color: #D2691E;
						border-radius: 3rpx;
					}
				}
				
				.city-grid {
					display: flex;
					flex-wrap: wrap;
					
					.city-item {
						width: 30%;
						margin: 0 1.5% 20px;
						height: 90rpx;
						background-color: #f8f5f0;
						border-radius: 16rpx;
						font-size: 30rpx;
						color: #333;
						text-align: center;
						line-height: 90rpx;
						transition: all 0.35s ease;
						box-shadow: 0 6rpx 15rpx rgba(0, 0, 0, 0.05);
						position: relative;
						overflow: hidden;
						
						/* 渐变效果 */
						&::before {
							content: '';
							position: absolute;
							top: 0;
							left: 0;
							right: 0;
							height: 50%;
							background: linear-gradient(to bottom, rgba(255, 255, 255, 0.5), transparent);
							z-index: 0;
						}
						
						&:active {
							background: linear-gradient(to bottom, rgba(139, 69, 19, 0.1), rgba(139, 69, 19, 0.05));
							color: #8B4513;
							transform: scale(0.95);
							box-shadow: 0 4rpx 10rpx rgba(139, 69, 19, 0.1);
						}
					}
				}
			}
		}
	}
	
	/* 地图弹窗 */
	.map-popup {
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
			background-color: rgba(0, 0, 0, 0.6);
			backdrop-filter: blur(4px);
		}
	}

	.map-container {
		position: absolute;
		left: 5%;
		right: 5%;
		top: 10%;
		height: 80%;
		background-color: #fff;
		border-radius: 30rpx;
		overflow: hidden;
		display: flex;
		flex-direction: column;
		box-shadow: 0 30rpx 80rpx rgba(0, 0, 0, 0.3);
		animation: zoomIn 0.3s ease-out;
	}

	.map-header {
		height: 110rpx;
		display: flex;
		justify-content: space-between;
		align-items: center;
		padding: 0 30rpx;
		border-bottom: 1px solid #f0f0f0;
		background: linear-gradient(to right, rgba(139, 69, 19, 0.05), transparent);
	}

	.map-title {
		font-size: 36rpx;
		font-weight: bold;
		color: #333;
		text-shadow: 0 2rpx 4rpx rgba(0, 0, 0, 0.05);
	}

	.close-btn {
		width: 70rpx;
		height: 70rpx;
		border-radius: 35rpx;
		background-color: #f0f0f0;
		display: flex;
		justify-content: center;
		align-items: center;
		font-size: 32rpx;
		color: #666;
		transition: all 0.3s ease;
		
		&:active {
			background-color: #e5e5e5;
			transform: scale(0.9);
		}
	}

	.location-map {
		flex: 1;
		width: 100%;
	}

	.map-footer {
		height: 220rpx;
		padding: 30rpx;
		border-top: 1px solid #f0f0f0;
		display: flex;
		flex-direction: column;
		justify-content: space-between;
		background: linear-gradient(to bottom, rgba(139, 69, 19, 0.02), rgba(139, 69, 19, 0.05));
	}

	.address {
		font-size: 30rpx;
		color: #666;
		background-color: rgba(248, 245, 240, 0.6);
		padding: 20rpx;
		border-radius: 15rpx;
		margin-bottom: 20rpx;
		
		&::before {
			content: '📍';
			margin-right: 10rpx;
		}
	}

	.navigation-btn {
		height: 90rpx;
		border-radius: 45rpx;
		background: linear-gradient(135deg, #D2691E, #8B4513);
		color: white;
		font-size: 32rpx;
		font-weight: 500;
		display: flex;
		justify-content: center;
		align-items: center;
		box-shadow: 0 10rpx 25rpx rgba(139, 69, 19, 0.3);
		margin: 0;
		transition: all 0.3s ease;
		
		&:active {
			transform: scale(0.97);
			box-shadow: 0 6rpx 15rpx rgba(139, 69, 19, 0.2);
		}
	}
}

@keyframes slideUp {
	from {
		transform: translateY(100%);
	}
	to {
		transform: translateY(0);
	}
}

@keyframes zoomIn {
	from {
		opacity: 0;
		transform: scale(0.9);
	}
	to {
		opacity: 1;
		transform: scale(1);
	}
}
</style> 