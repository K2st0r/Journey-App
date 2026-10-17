// 日照市景区AR模型数据管理
export default class ModelsAPI {
  constructor() {
    this.baseUrl = '/api/models';
  }

  // 获取日照市所有景区模型
  async getRizhaoModels() {
    try {
      const response = await uni.request({
        url: `${this.baseUrl}/rizhao`,
        method: 'GET'
      });
      
      if (response.data.code === 200) {
        return response.data.data;
      } else {
        // 返回本地数据作为fallback
        return this.getLocalModels();
      }
    } catch (error) {
      console.warn('获取远程模型数据失败，使用本地数据:', error);
      return this.getLocalModels();
    }
  }

  // 本地模型数据
  getLocalModels() {
    return [
      {
        id: 1,
        name: '日照灯塔',
        category: '标志建筑',
        description: '日照市的标志性建筑，建于1958年，高46.7米，是日照港的重要导航设施，也是日照市的城市地标。',
        location: {
          latitude: 35.4264,
          longitude: 119.5265,
          address: '日照市东港区日照港'
        },
        icon: '/static/models/lighthouse/icon.png',
        preview: '/static/models/lighthouse/preview.jpg',
        modelUrl: '/static/models/lighthouse/lighthouse.gltf',
        textureUrl: '/static/models/lighthouse/textures/',
        scale: { x: 0.1, y: 0.1, z: 0.1 },
        position: { x: 0, y: 0, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: true,
        downloadSize: '2.5MB',
        difficulty: 'easy', // 识别难度
        tips: '请将摄像头对准空旷的平面，确保光线充足'
      },
      {
        id: 2,
        name: '万平口海滨景区',
        category: '自然风光',
        description: '国家4A级旅游景区，以优质的沙滩、清澈的海水和完善的旅游设施而闻名，是日照最受欢迎的海滨浴场。',
        location: {
          latitude: 35.3886,
          longitude: 119.5431,
          address: '日照市东港区万平口风景区'
        },
        icon: '/static/models/wanpingkou/icon.png',
        preview: '/static/models/wanpingkou/preview.jpg',
        modelUrl: '/static/models/wanpingkou/beach.gltf',
        textureUrl: '/static/models/wanpingkou/textures/',
        scale: { x: 0.2, y: 0.1, z: 0.2 },
        position: { x: 0, y: 0, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: false,
        downloadSize: '4.2MB',
        difficulty: 'medium',
        tips: '建议在室外使用，有助于更好的AR跟踪'
      },
      {
        id: 3,
        name: '五莲山风景区',
        category: '山岳景观',
        description: '国家4A级风景区，以奇峰异石、古刹名寺而著称。主峰五莲峰海拔515.7米，山上有明代古刹光明寺。',
        location: {
          latitude: 35.7833,
          longitude: 119.2167,
          address: '日照市五莲县五莲山风景区'
        },
        icon: '/static/models/wulianshan/icon.png',
        preview: '/static/models/wulianshan/preview.jpg',
        modelUrl: '/static/models/wulianshan/mountain.gltf',
        textureUrl: '/static/models/wulianshan/textures/',
        scale: { x: 0.05, y: 0.05, z: 0.05 },
        position: { x: 0, y: -0.5, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: false,
        downloadSize: '6.8MB',
        difficulty: 'hard',
        tips: '请确保有足够的空间来展示山峰模型'
      },
      {
        id: 4,
        name: '竹洞天风景区',
        category: '生态园林',
        description: '华北地区最大的竹文化主题公园，有各类竹子100多个品种，形成了独特的竹林生态景观。',
        location: {
          latitude: 35.4581,
          longitude: 119.4286,
          address: '日照市东港区竹洞天风景区'
        },
        icon: '/static/models/zhudongtian/icon.png',
        preview: '/static/models/zhudongtian/preview.jpg',
        modelUrl: '/static/models/zhudongtian/bamboo.gltf',
        textureUrl: '/static/models/zhudongtian/textures/',
        scale: { x: 0.3, y: 0.3, z: 0.3 },
        position: { x: 0, y: 0, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: true,
        downloadSize: '3.6MB',
        difficulty: 'easy',
        tips: '竹林模型支持风吹动画效果'
      },
      {
        id: 5,
        name: '日照海洋公园',
        category: '海洋馆',
        description: '集海洋动物展示、科普教育、休闲娱乐于一体的现代化海洋主题公园，拥有各类海洋生物600多种。',
        location: {
          latitude: 35.3742,
          longitude: 119.5589,
          address: '日照市东港区万平口二路99号'
        },
        icon: '/static/models/oceanpark/icon.png',
        preview: '/static/models/oceanpark/preview.jpg',
        modelUrl: '/static/models/oceanpark/aquarium.gltf',
        textureUrl: '/static/models/oceanpark/textures/',
        scale: { x: 0.15, y: 0.15, z: 0.15 },
        position: { x: 0, y: 0, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: true,
        downloadSize: '5.2MB',
        difficulty: 'medium',
        tips: '包含海洋生物游泳动画'
      },
      {
        id: 6,
        name: '东夷小镇',
        category: '文化古镇',
        description: '以龙山文化、东夷文化为主题的特色小镇，展现4000多年前东夷人的生活场景和文化风貌。',
        location: {
          latitude: 35.3956,
          longitude: 119.5267,
          address: '日照市东港区两城街道'
        },
        icon: '/static/models/dongyi/icon.png',
        preview: '/static/models/dongyi/preview.jpg',
        modelUrl: '/static/models/dongyi/ancient_town.gltf',
        textureUrl: '/static/models/dongyi/textures/',
        scale: { x: 0.08, y: 0.08, z: 0.08 },
        position: { x: 0, y: -0.2, z: 0 },
        rotation: { x: 0, y: 0, z: 0 },
        animation: false,
        downloadSize: '7.5MB',
        difficulty: 'hard',
        tips: '建筑群体较大，建议在空旷场所使用'
      }
    ];
  }

  // 获取特定模型详情
  async getModelDetail(modelId) {
    const models = await this.getRizhaoModels();
    return models.find(model => model.id === modelId);
  }

  // 按分类获取模型
  async getModelsByCategory(category) {
    const models = await this.getRizhaoModels();
    return models.filter(model => model.category === category);
  }

  // 获取推荐模型（基于位置）
  async getRecommendedModels(userLocation) {
    const models = await this.getRizhaoModels();
    
    // 计算距离并排序
    const modelsWithDistance = models.map(model => {
      const distance = this.calculateDistance(
        userLocation.latitude,
        userLocation.longitude,
        model.location.latitude,
        model.location.longitude
      );
      return { ...model, distance };
    });

    // 按距离排序，返回最近的3个
    return modelsWithDistance
      .sort((a, b) => a.distance - b.distance)
      .slice(0, 3);
  }

  // 计算两点间距离（简化版）
  calculateDistance(lat1, lon1, lat2, lon2) {
    const R = 6371; // 地球半径（公里）
    const dLat = this.toRad(lat2 - lat1);
    const dLon = this.toRad(lon2 - lon1);
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
      Math.cos(this.toRad(lat1)) * Math.cos(this.toRad(lat2)) *
      Math.sin(dLon / 2) * Math.sin(dLon / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    return R * c;
  }

  toRad(degree) {
    return degree * (Math.PI / 180);
  }

  // 预加载模型
  async preloadModel(modelId) {
    const model = await this.getModelDetail(modelId);
    if (!model) return false;

    try {
      // 预下载模型文件
      const response = await uni.downloadFile({
        url: model.modelUrl,
        header: {
          'Cache-Control': 'max-age=86400'
        }
      });

      if (response.statusCode === 200) {
        // 保存到本地
        const savedFilePath = await uni.saveFile({
          tempFilePath: response.tempFilePath
        });
        
        // 更新本地缓存
        uni.setStorageSync(`model_${modelId}`, {
          ...model,
          localPath: savedFilePath.savedFilePath,
          downloadTime: Date.now()
        });

        return true;
      }
      return false;
    } catch (error) {
      console.error('预加载模型失败:', error);
      return false;
    }
  }

  // 获取缓存的模型
  getCachedModel(modelId) {
    try {
      const cached = uni.getStorageSync(`model_${modelId}`);
      if (cached && cached.localPath) {
        // 检查文件是否还存在
        return cached;
      }
      return null;
    } catch (error) {
      return null;
    }
  }

  // 清理过期缓存
  cleanExpiredCache() {
    try {
      const storageInfo = uni.getStorageInfoSync();
      const now = Date.now();
      const expireTime = 7 * 24 * 60 * 60 * 1000; // 7天

      storageInfo.keys.forEach(key => {
        if (key.startsWith('model_')) {
          const cached = uni.getStorageSync(key);
          if (cached && cached.downloadTime) {
            if (now - cached.downloadTime > expireTime) {
              uni.removeStorageSync(key);
              // 删除本地文件
              if (cached.localPath) {
                uni.removeSavedFile({
                  filePath: cached.localPath
                });
              }
            }
          }
        }
      });
    } catch (error) {
      console.error('清理缓存失败:', error);
    }
  }

  // 获取所有分类
  getCategories() {
    return [
      { id: 'all', name: '全部', icon: '🏛️' },
      { id: '标志建筑', name: '标志建筑', icon: '🗼' },
      { id: '自然风光', name: '自然风光', icon: '🏖️' },
      { id: '山岳景观', name: '山岳景观', icon: '⛰️' },
      { id: '生态园林', name: '生态园林', icon: '🎋' },
      { id: '海洋馆', name: '海洋馆', icon: '🐠' },
      { id: '文化古镇', name: '文化古镇', icon: '🏘️' }
    ];
  }

  // 搜索模型
  async searchModels(keyword) {
    const models = await this.getRizhaoModels();
    const lowercaseKeyword = keyword.toLowerCase();
    
    return models.filter(model => 
      model.name.toLowerCase().includes(lowercaseKeyword) ||
      model.description.toLowerCase().includes(lowercaseKeyword) ||
      model.category.toLowerCase().includes(lowercaseKeyword)
    );
  }
} 