import request from './request';
import user from './user';
import product from './product.js';
import cart from './cart';
import address from './address';
import order from './order';
import favorites from './favorites';
import buildings from './buildings';
import heritage from './heritage';
import tickets from './tickets';
import activities from './activities';
import forum from './forum';
import userProfile from './user_profile';
import resetPassword from './reset_password';
import arExperiences from './ar_experiences';

// API基本URL
export const baseUrl = "http://localhost:8080";

// 导出所有API
export default {
  request,
  user,
  product,
  cart,
  address,
  order,
  favorites,
  buildings,
  heritage,
  tickets,
  activities,
  forum,
  userProfile,
  resetPassword,
  arExperiences
}; 