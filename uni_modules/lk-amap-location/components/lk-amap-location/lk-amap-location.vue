<!-- 高德位置信息地图公共组件 -->
<template>
  <view
    class="lk-amap-location"
    :style="{width: mapWidth, height: mapHeight}"
    :prop="prop"
    :isGeo="isGeo"
    :infowindowContent="infowindowContent"
    :change:prop="locationModule.loadAmap"
    :change:isGeo="locationModule.getGeolocation"
    :change:infowindowContent="locationModule.infowindowContentShow"
  >
    <view class="location-map" :id="mapId"></view>
    <image class="location-icon" :src="geoIcon" v-if="geoIcon" @click="autoGeo"></image>
    <slot></slot>
  </view>
</template>

<script>
  export default {
    name: 'lk-amap-location',
    data() {
      return {
        prop: {},
        isGeo: false
      }
    },
    props: {
      // 地图标注列表
      markers: {
        type: Array,
        default: () => []
      },
      // 用户自动定位标注
      geo: {
        type: Object,
        default: null
      },
      // 地图标注自定义信息窗体html
      infowindowContent: {
        type: Object,
        default: null
      },
      // 地图容器id
      mapId: {
        type: String,
        default: Math.random().toString(16).substring(2, 15)
      },
      // 地图容器宽度
      mapWidth: {
        type: [String, Number],
        default: '100%'
      },
      // 地图容器高度
      mapHeight: {
        type: [String, Number],
        default: '100%'
      },
      // 地图是否自适应显示
      fitView: {
        type: Boolean,
        default: true
      },
      // 地图比例尺控件
      scale: {
        type: Object,
        default: null
      },
      // 地图缩放控件
      toolBar: {
        type: Object,
        default: null
      },
      // 是否启用高德安全密钥jscode
      useJscode: {
        type: Boolean,
        default: true
      },
      // 代理服务器域名或地址
      serviceHost: {
        type: String,
        default: ''
      },
      // 申请的高德地图Web端的key值
      amapKey: {
        type: String,
        required: true
      },
      // 自动定位图标，只支持绝对路径，不支持相对路径
      geoIcon: {
        type: String,
        default: '/uni_modules/lk-amap-location/static/location.png'
      },
      // 地图缩放级别
      zoom: {
        type: Number,
        default: 10
      },
      // 地图中心点坐标
      center: {
        type: Object,
        default: null
      }
    },
    mounted() {
      this.refresh()
    },
    watch: {
      markers() {
        this.refresh()
      }
    },
    methods: {
      getError(msg) {
        console.error(msg)
        this.$emit('error', msg)
        this.isGeo = false
      },
      getGeo(position) {
        this.$emit('current-positon', position)
        this.isGeo = false
      },
      openInfoWindow(index) {
        this.$emit('open-info-window', index)
      },
      mapReady() {
        this.$emit('map-ready')
      },
      autoGeo() {
        this.isGeo = true
      },
      refresh() {
        this.prop = {
          mapId: this.mapId,
          fitView: this.fitView,
          scale: this.scale,
          toolBar: this.toolBar,
          markers: this.markers,
          useJscode: this.useJscode,
          serviceHost: this.serviceHost,
          amapKey: this.amapKey,
          geo: this.geo,
          zoom: this.zoom,
          center: this.center,
        }
      }
    }
  }
</script>

<script module="locationModule" lang="renderjs">
  /**
   * 地球坐标系(WGS-84)转火星坐标系(GCJ)
   */
  const pi = Math.PI
  const a = 6378245.0 // 卫星椭球坐标投影到平面地图坐标系的投影因子
  const ee = 0.00669342162296594323 // 椭球的偏心率

  const transformWGS2GCJ = (wgLon, wgLat) => {
    // 判断是否在国内，不在国内则不做偏移
    const outOfChina = (lon, lat) => (lon < 72.004 || lon > 137.8347) && (lat < 0.8293 || lat > 55.8271)

    if (outOfChina(wgLon, wgLat)) {
      return {
        lng: wgLon,
        lat: wgLat
      }
    }

    const transformLat = (x, y) => {
      let ret = -100.0 + 2.0 * x + 3.0 * y + 0.2 * y * y + 0.1 * x * y + 0.2 * Math.sqrt(Math.abs(x))
      ret += (20.0 * Math.sin(6.0 * x * pi) + 20.0 * Math.sin(2.0 * x * pi)) * 2.0 / 3.0
      ret += (20.0 * Math.sin(y * pi) + 40.0 * Math.sin(y / 3.0 * pi)) * 2.0 / 3.0
      ret += (160.0 * Math.sin(y / 12.0 * pi) + 320 * Math.sin(y * pi / 30.0)) * 2.0 / 3.0
      return ret
    }

    const transformLon = (x, y) => {
      let ret = 300.0 + x + 2.0 * y + 0.1 * x * x + 0.1 * x * y + 0.1 * Math.sqrt(Math.abs(x))
      ret += (20.0 * Math.sin(6.0 * x * pi) + 20.0 * Math.sin(2.0 * x * pi)) * 2.0 / 3.0
      ret += (20.0 * Math.sin(x * pi) + 40.0 * Math.sin(x / 3.0 * pi)) * 2.0 / 3.0
      ret += (150.0 * Math.sin(x / 12.0 * pi) + 300.0 * Math.sin(x / 30.0 * pi)) * 2.0 / 3.0
      return ret
    }

    let dLat = transformLat(wgLon - 105.0, wgLat - 35.0)
    let dLon = transformLon(wgLon - 105.0, wgLat - 35.0)
    const radLat = wgLat / 180.0 * pi
    let magic = Math.sin(radLat)
    magic = 1 - ee * magic * magic
    const sqrtMagic = Math.sqrt(magic)
    dLat = (dLat * 180.0) / ((a * (1 - ee)) / (magic * sqrtMagic) * pi)
    dLon = (dLon * 180.0) / (a / sqrtMagic * Math.cos(radLat) * pi)
    return {
      lng: wgLon + dLon,
      lat: wgLat + dLat
    }
  }

  export default {
    methods: {
      // 引入高德地图
      loadAmap(prop) {
        if (!prop.mapId) {
          return
        }
        if (window.AMap) {
          this.initMap(prop)
        } else {
          if (!prop.amapKey) {
            this.$ownerInstance.callMethod('getError', '缺少高德地图Web端的key值')
            return
          }
          if (prop.useJscode) {
            // 搭配代理服务器并携带安全密钥转发
            window._AMapSecurityConfig = {
              serviceHost: prop.serviceHost + '/_AMapService' // 例如 ：serviceHost:'http://1.1.1.1:80/_AMapService'
            }
          }
          // 动态引入较大类库避免影响页面展示
          const script = document.createElement('script')
          script.src = 'https://webapi.amap.com/maps?v=2.0&key=' + prop.amapKey + '&plugin=AMap.Geocoder,AMap.Scale,AMap.ToolBar' // 移动端不支持2.0版本
          script.onload = () => this.initMap(prop)
          document.head.appendChild(script)
        }
      },
      // 初始化地图
      initMap({mapId, markers, geo, scale, toolBar, fitView, zoom, center}) {
        if (!this.map) {
          // 设置地图初始化参数
          const mapOptions = {
            resizeEnable: true,
            zoom: zoom || 10
          }
          
          // 如果有中心点坐标，设置地图中心
          if (center && center.latitude && center.longitude) {
            mapOptions.center = new AMap.LngLat(center.longitude, center.latitude)
          }
          
          this.map = new AMap.Map(mapId, mapOptions)
          this.map.on('complete', () => {
            this.mapGeo = geo
            if (AMap.Geolocation) {
              this.getGeolocation(true)
            } else {
              AMap.plugin('AMap.Geolocation', () => this.getGeolocation(true))
            }
            this.$ownerInstance.callMethod('mapReady')
          })
          if (scale) {
            const mapScale = new AMap.Scale(scale)
            this.map.addControl(mapScale)
          }
          if (toolBar) {
            const mapToolBar = new AMap.ToolBar(toolBar)
            this.map.addControl(mapToolBar)
          }
        }
        if (this.mapMarkers) {
          this.map.remove(this.mapMarkers)
          this.mapMarkers = null
        }
        if (!markers || !markers.length) {
          return
        }
        for (let i = 0; i < markers.length; i++) {
          this.getMarker(markers[i], i)
        }
        if (fitView) {
          this.map.setFitView()
        } else if (markers.length === 1) {
          // 如果有自定义中心点，使用自定义中心点，否则以marker为中心
          const mapCenter = center && center.latitude && center.longitude 
            ? new AMap.LngLat(center.longitude, center.latitude)
            : new AMap.LngLat(markers[0].lng, markers[0].lat)
          this.map.setZoomAndCenter(zoom || 10, mapCenter)
        } else if (center && center.latitude && center.longitude) {
          // 多个marker时，如果指定了中心点，使用指定中心点和缩放级别
          this.map.setZoomAndCenter(zoom || 10, new AMap.LngLat(center.longitude, center.latitude))
        }
      },
      getGeolocation(isGeo) {
        if (!window.AMap || !isGeo || !this.mapGeo) {
          return
        }
        const geolocation = new AMap.Geolocation()
        geolocation.getCurrentPosition((status, res) => {
          if (status === 'complete') {
            // 定位信息返回的是gps坐标系，要转成高德坐标系
            const gcj02 = transformWGS2GCJ(res.position.lng, res.position.lat)
            this.$ownerInstance.callMethod('getGeo', gcj02)
            if (this.mapGeo.width) {
              this.getMarker({
                lng: gcj02.lng,
                lat: gcj02.lat,
                ...this.mapGeo
              })
            }
            this.map.setFitView()
          } else {
            this.$ownerInstance.callMethod('getError', '用户自动定位失败')
          }
        })
      },
      getMarker({lng, lat, icon, width, height, anchor = 'center'}, index) {
        const marker = new AMap.Marker({
          map: this.map,
          content: icon && `<img style="width: ${width}px; height: ${height}px;" src="${icon}" />` || '',
          position: new AMap.LngLat(lng, lat, true),
          offset: new AMap.Pixel(0, 0),
          anchor
        })
        marker.on('click', () => this.$ownerInstance.callMethod('openInfoWindow', index))
        if (this.mapMarkers) {
          this.mapMarkers.push(marker)
        } else {
          this.mapMarkers = [marker]
        }
      },
      infowindowContentShow(infowindow) {
        if (!infowindow) {
          return
        }
        this.map.clearInfoWindow()
        const infoWindow = new AMap.InfoWindow({
          showShadow: true,
          content: infowindow.content,
          position: infowindow.position,
          offset: new AMap.Pixel(0, -42),
          closeWhenClickMap: true,
          autoMove: false
        })
        infoWindow.open(this.map)
      }
    }
  }
</script>

<style lang="scss">
  .lk-amap-location {
    position: relative;
    .location-icon {
      position: absolute;
      z-index: 10;
      bottom: 36px;
      right: 12px;
      width: 48rpx;
      height: 48rpx;
    }
    .location-map {
      width: 100%;
      height: 100%;
    }
  }
</style>
