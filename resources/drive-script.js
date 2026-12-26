// Nhận ảnh từ trang quản trị truyện và lưu vào Google Drive của bạn.
// Khoá dưới đây giống như mật khẩu, đừng gửi mã này cho người khác.
const KEY = __KEY__;
const ROOT = __ROOT__;

function doGet() {
  return ContentService.createTextOutput('Đang chạy. Hãy dán địa chỉ này vào trang Cài đặt.');
}

function doPost(e) {
  try {
    const data = JSON.parse(e.postData.contents);
    if (data.key !== KEY) return reply({ error: 'Sai khoá. Hãy sao chép lại mã trong trang Cài đặt.' });
    const lock = LockService.getScriptLock();
    lock.waitLock(60000);
    let folder;
    try {
      folder = openFolder(data.folders || []);
    } finally {
      lock.releaseLock();
    }
    if (!data.image) return reply({ ok: true });
    const blob = Utilities.newBlob(Utilities.base64Decode(data.image), data.type, data.name);
    return reply({ id: folder.createFile(blob).getId() });
  } catch (error) {
    return reply({ error: String(error.message || error) });
  }
}

// Mở hoặc tạo lần lượt: thư mục gốc > truyện > chương. Ai có link thì xem được thư mục gốc và mọi ảnh bên trong.
function openFolder(folders) {
  const saved = PropertiesService.getScriptProperties();
  let parent = null;
  let created = false;
  [{ key: 'root', name: ROOT }].concat(folders).forEach(({ key, name }) => {
    let folder = null;
    const id = created ? null : saved.getProperty(key);
    if (id) {
      try {
        folder = DriveApp.getFolderById(id);
        if (folder.isTrashed()) folder = null;
      } catch (error) { /* thư mục đã bị xoá: tạo lại */ }
    }
    if (!folder) {
      created = true;
      folder = parent ? parent.createFolder(name) : DriveApp.createFolder(name);
      if (!parent) folder.setSharing(DriveApp.Access.ANYONE_WITH_LINK, DriveApp.Permission.VIEW);
      saved.setProperty(key, folder.getId());
    }
    parent = folder;
  });
  return parent;
}

function reply(data) {
  return ContentService.createTextOutput(JSON.stringify(data)).setMimeType(ContentService.MimeType.JSON);
}
