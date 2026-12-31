/*
 * P61 - 2.4.1
 * Deal with needing a foreign key constraint on memListDates to dateRanges on nickname
 */

-- add column, allow null for initial setting
ALTER TABLE memListDates ADD COLUMN conid int DEFAUlT NULL AFTER id;

-- get the value from memList
UPDATE memListDates d
    JOIN memList m ON m.id = d.memId
SET d.conid = m.conid
WHERE IFNULL(d.conid, 0) != m.conid;

-- make the column non null for foreign key constraint
ALTER TABLE memListDates MODIFY COLUMN conid int NOT NULL COMMENT
    'Denormalized conid to allow for on update cascade from nickname in dateRanges table';
-- add missing comment
ALTER TABLE memListDates MODIFY COLUMN nickName varchar(16) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci
    DEFAULT NULL COMMENT 'dateRanges nickname for automatic updates';

-- clear any blank nick names for enforcing foreign key
UPDATE memListDates SET nickName = null where nickName = '';

-- add constraints on conid
ALTER TABLE dateRanges ADD CONSTRAINT FOREIGN KEY dr_conlist(conid) REFERENCES conlist(id) ON UPDATE CASCADE;

-- add constraint on nickname using both nickname and conid
ALTER TABLE dateRanges ADD UNIQUE INDEX dr_conidName(conid, nickName);

-- clear invalid nicknames
UPDATE memListDates m
    LEFT OUTER JOIN dateRanges d ON d.conid = m.conid and d.nickName = m.nickName
SET m.nickName = null
WHERE d.nickName is null;

-- add update constraint for nickName
ALTER TABLE memListDates ADD CONSTRAINT FOREIGN KEY mld_dateRange(conid, nickName)
    REFERENCES dateRanges(conid, nickName) ON UPDATE CASCADE;

INSERT INTO patchLog(id, name) VALUES(61, 'Release 2.4.1');
