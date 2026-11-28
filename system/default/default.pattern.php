<?php
return [
	'CATEGORY' => [ #Taxonomie der Kategorien, z.B. Produktkategorien
		'Active' => ['Type' => 'checkbox'],
		'ParentId' => ['Type' => 'id', 'ForeignKey' => 1], # ID der übergeordneten Kategorie
		'BreadcrumbIds' => ['Type' => 'text'], # z.B. "Id1|Id2" es wird nicht die eigene ID aufgenommen
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'],	# z.B. "Kategorie-Titel"
				'BreadcrumbTitle' => ['Type' => 'text'], # z.b. "ParentTitle1|Unter-KategorieTtiel2" es wird nicht eigener Title aufgenommen
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				'Sort' => ['Type' => 'int'], # Sortierreihenfolge
				'ItemMin' => ['Type' => 'int'], # Mindestanzahl der Elemente wird vererbt an unter kategorien, wenn gesetzt überschreibt den wert von ober kategorie oder vom Attribute selbst
				'ItemMax' => ['Type' => 'int'], # Höchstanzahl der Elemente wird vererbt an unter kategorien, wenn gesetzt überschreibt den wert von ober kategorie oder vom Attribute selbst
				'D' => [
					'PROPERTY' => [ # nur gültig, wenn StructureType 'object' oder 'collection' ist
						'Active' => ['Type' => 'checkbox'],
						'Required' => ['Type' => 'checkbox'],
						'I18n' => ['Type' => 'checkbox'], # Internationalisierung aktivieren, erbt von Attribute oder von ober Kategorie
						'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
						'Enum' => ['Type' => 'json'], # vordefinierte Auswahl möglichkeiten
						'EnumState' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']], # Optional, nur wenn Enum werte gesetzt sind, muss hier definiert werden, wie sie behandelt werden sollen
						'D' => [
							'LANGUAGE' => [
								'Enum' => ['Type' => 'json'], # Nur bei I18N aktiv, enthält die übersetzten Enum Werte
							],
						],
					],
				],
			],
		],
	],

	'ATTRIBUTE_SET' => [ # Todo: Veraltet soll nicht mehr genutzt werden. Die Atribute sollen an die Categorien hängen diese wiederum vererben sie an die Artikel.
		'Active' => ['Type' => 'checkbox'],
		'D' => [
			'LANGUAGE' => [
				'Title' => ['Type' => 'text'],
			],
			'ATTRIBUTE_GROUP' => [
				'Active' => ['Type' => 'checkbox'],
				'CustomerGroup' => ['Type' => 'multiselect'],
				'D' => [
					'LANGUAGE' => [
						'Title' => ['Type' => 'text'],
					],
					'ATTRIBUTE' => [
						'Active' => ['Type' => 'checkbox'],
						'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
						'StructureType'	=> ['Type' => 'text', 'enum' => ['simple', 'object', 'collection']], # Defines the structure type of the attribute
						'ItemMin' => ['Type' => 'int'], # nur gültig, wenn StructureType 'collection' ist
						'ItemMax' => ['Type' => 'int'], # nur gültig, wenn StructureType 'collection' ist
						#'AssignMode' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']],
						'D' => [
						'PROPERTY' => [ # nur gültig, wenn StructureType 'object' oder 'collection' ist
							'Active' => ['Type' => 'checkbox'],
							'Required' => ['Type' => 'checkbox'],
							'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
							'Enum' => ['Type' => 'json'],
							'EnumState' => ['Type' => 'text', 'Enum' => ['prepend', 'append', 'overwrite']],
							'D' => [
								'LANGUAGE' => [
									'Enum' => ['Type' => 'json'],
								]
						],
					]]],
				],
			],
		],
	],


	'ATTRIBUTE' => [
		'Active' => ['Type' => 'checkbox'],
		'Sort' => ['Type' => 'number'],
		'ItemMin' => ['Type' => 'int'], # Mindestanzahl der Elemente wird vererbt an Kategorien
		'ItemMax' => ['Type' => 'int'], # Höchstanzahl der Elemente wird vererbt an Kategorien
		#'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
		#'I18n' => ['Type' => 'checkbox'],
		#'Enum' => ['Type' => 'json'], # eintrag als JSON-Array
		#'StructureType'	=> ['Type' => 'text', 'enum' => ['simple', 'object', 'collection']], # Defines the structure type of the attribute
		'D' => [
			'PROPERTY' => [ # Property können Atribute enthalten, müssen aber nicht.
				'Active' => ['Type' => 'checkbox'],
				'Sort' => ['Type' => 'number'],
				'Required' => ['Type' => 'checkbox'],
				'FieldType' => ['Type' => 'text', 'enum' => ['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput']],
				'I18n' => ['Type' => 'checkbox'], # Internationalisierung aktivieren vererbt an Kategorien
				'Enum' => ['Type' => 'json'],
				'D' => [
					'LANGUAGE' => [ # Property Name z.B: value = 100, einheit = cm
						'Title' => ['Type' => 'text'],
						'Description' => ['Type' => 'text'],
						'Enum' => ['Type' => 'json'],
				]],
			],
			'LANGUAGE' => [ # Attribut Name z.b. Breite
				'Title' => ['Type' => 'text'],
				'Description' => ['Type' => 'text'],
				'Enum' => ['Type' => 'json'],
			],
		],
	],
	'ARTICLE' => [
		'Active' => ['Type' => 'checkbox'],
		'CategoryId' => ['Type' => 'id'],
		#'AttributeSetId' => ['Type' => 'id'],
		#'AttributeGroupId' => ['Type' => 'id'],
		'ParentId' => ['Type' => 'id', 'ForeignKey' => 1],
		'VariantImageState' => ['Type' => 'text'],
		'D' => [
			'STOCK' => [
				'Active' => ['Type' => 'checkbox'],
				'WAREHOUSE' => ['Type' => 'id'],
				'Stock' => ['Type' => 'number'],
			],
			'CUSTOMERGROUP' => [ # Kundenspezifische Eigenschaften, z.b. für Idividuelle Preise wie spezielle Preise pro Kundengruppe
				'Active' => ['Type' => 'checkbox'],
				'Value' => ['Type' => 'text'],
				'D' => ['ATTRIBUTE' => ['D' => ['ITEM' => ['D' => ['PROPERTY' => [
					'Active' => ['Type' => 'checkbox'],
					'Value' => ['Type' => 'text'],
					'D' => [ 'LANGUAGE' => [
						'Value' => ['Type' => 'text'],
					]]
				]]]]]],
			],
			'ATTRIBUTE' => [
				'Active' => ['Type' => 'checkbox'],
				#'Value' => ['Type' => 'text'], # Nicht lokalisierter Simple-Wert
				'D' => [
					/*'PROPERTY' => [
						#'Active' => ['Type' => 'checkbox'],
						'Value' => ['Type' => 'text'],
						'D' => [
							'LANGUAGE' => [
								'Value' => ['Type' => 'text'],
							]
						]
					],*/
					'ITEM' => [ # Attribute können mehrfach zum Artikel zugewiesen werden, bzw. Property eines Attributs kann mehrfach pro Attribute zugeordnet werden
						'D' => [
							'PROPERTY' => [ # Attribute können Property enthalten, müssen aber nicht.
								#'Active' => ['Type' => 'checkbox'],
								'Value' => ['Type' => 'text'],
								'D' => [
									'LANGUAGE' => [
										'Value' => ['Type' => 'text'],
								]
							],
						]
					]],
					/*'LANGUAGE' => [ # Lokalisierter Simple-Wert
						'Value' => ['Type' => 'text'],
					],*/
				],
			],
		],
	],
	'ACCOUNT' => [
		'Active' => ['Type' => 'checkbox'],
		'UserId' => ['Type' => 'id'],	# Master user ID for the account
		'Name' => ['Type' => 'text'],
		'Number' => ['Type' => 'text'],
		'InvoiceAddressId' => ['Type' => 'id'],
		'D' => [
		'USER' => [
			'Active' => ['Type' => 'checkbox'],
			'Role' => ['Type' => 'text'],	# admin, user
		],
		'ADDRESS' => [
			'Active' => ['Type' => 'checkbox'],
			'FName' => ['Type' => 'text'],
			'LName' => ['Type' => 'text'],
			'Street' => ['Type' => 'text'],
			'HNumber' => ['Type' => 'text'],
			'Postcode' => ['Type' => 'text'],
			'City' => ['Type' => 'text'],
			'CountryId' => ['Type' => 'id'],
			'Phone' => ['Type' => 'text'],
			'Mail' => ['Type' => 'text'],
		],
		'MEMO' => [
			'Active' => ['Type' => 'checkbox'],
			'Name' => ['Type' => 'text'],
			'D' => ['ARTICLE' => [
				'Active' => ['Type' => 'checkbox'],
				'Quantity' => ['Type' => 'number']
			]],
		],
		'ORDER' => [
			'Active' => ['Type' => 'checkbox'],
			'CustomerId' => ['Type' => 'id'],
			'Number' => ['Type' => 'text'],
			'DateTime' => ['Type' => 'text'],
			'PaymentId' => ['Type' => 'id'],
			'FName' => ['Type' => 'text'],
			'LName' => ['Type' => 'text'],
			'Street' => ['Type' => 'text'],
			'HNumber' => ['Type' => 'text'],
			'Postcode' => ['Type' => 'text'],
			'City' => ['Type' => 'text'],
			'CountryId' => ['Type' => 'id'],
			'Phone' => ['Type' => 'text'],
			'Mail' => ['Type' => 'text'],
			'D' => [
				'ARTICLE' => [
					'Active' => ['Type' => 'checkbox'],
					'Number' => ['Type' => 'text'],
					'Title' => ['Type' => 'text'],
					'Stock' => ['Type' => 'text'],
					'Price' => ['Type' => 'text'],
				],
				'DELIVERY' => [
					'Active' => ['Type' => 'checkbox'],
					'FName' => ['Type' => 'text'],
					'LName' => ['Type' => 'text'],
					'Street' => ['Type' => 'text'],
					'HNumber' => ['Type' => 'text'],
					'Postcode' => ['Type' => 'text'],
					'City' => ['Type' => 'text'],
					'CountryId' => ['Type' => 'id'],
					'Phone' => ['Type' => 'text'],
					'Mail' => ['Type' => 'text'],
					'ShippingId' => ['Type' => 'id'],
					'Status' => ['Type' => 'text'],
					'ShippedDate' => ['Type' => 'text'],
					'TrackingNumber' => ['Type' => 'text'],
					'D' => ['ARTICLE' => [
						'Active' => ['Type' => 'checkbox'],
						'Number' => ['Type' => 'text'],
						'Title' => ['Type' => 'text'],
						'Stock' => ['Type' => 'text'],
						'Weight' => ['Type' => 'text'],
					]],
				],
			],
		],
		],
	],
];
